<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\RuleMap;

final class PhpMigrationTest extends TestCase
{
    private const SOURCE = <<<'PHP'
        <?php

        /** @readonly */
        final class Bag {}

        list($a, $b) = $items;
        $a = isset($a) ? $a : 1;
        $b = $b ?? 0755;
        $f = function () use ($a) { return $a; };
        $r = rand();
        PHP;

    public function testOnlyTheAdditionalPresetEnablesTheMigrationRules(): void
    {
        $map = new RuleMap('php-migration');
        $codes = [];
        foreach ($map->entries as $entry) {
            $codes = [...$codes, ...$entry->rules];
        }

        $sources = ['Bag' => self::SOURCE];
        self::assertSame([], array_intersect($codes, (new MagoWorkspace())->issues($sources, '8.2')));
        self::assertSame([], array_diff($codes, $map->workspace()->issues($sources, '8.2')));
    }

    public function testBothPresetsSettleTogether(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $fixed = $mago->recipe(['Bag' => self::SOURCE], '8.2');
        self::assertSame(
            <<<'PHP'
                <?php

                final readonly class Bag
                {
                }

                [$a, $b] = $items;
                $a ??= 1;
                $b ??= 0o755;
                $f = static fn () => $a;
                $r = random_int(0, getrandmax());

                PHP,
            $fixed['Bag'],
        );
        self::assertSame([], $mago->issues($fixed, '8.2'));
        self::assertSame($fixed, $mago->recipe($fixed, '8.2'));
    }

    public function testReadonlyNeedsPhp82(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $sources = ['Bag' => '<?php /** @readonly */ class Bag { public function __construct(public int $n = 1) {} }'];
        $rules = ['symfony/phpdoc_readonly_class_comment_to_keyword'];
        self::assertSame(['Bag' => 0], $mago->report($sources, '8.1', $rules));
        self::assertSame($sources, $mago->fix($sources, '8.1', $rules));
        self::assertSame(['Bag' => 1], $mago->report($sources, '8.2', $rules));
        self::assertSame($sources, $mago->fix($sources, '8.2', $rules, safety: []));
    }

    public function testRandomCallsRespectScopeAndArity(): void
    {
        $source = <<<'PHP'
            <?php
            namespace Example;
            use function Other\mt_srand;
            function rand() {}
            rand();
            mt_srand(1);
            $this->mt_rand();
            Other\rand();
            mt_rand(...);
            mt_rand(1);
            mt_srand(1, 2);
            mt_getrandmax(1);
            PHP;
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/random_api_migration'];
        $shadowed = '<?php namespace Example; use function Other\\getrandmax; rand();';
        self::assertSame([0, 0], $mago->report([$source, $shadowed], '8.2', $rules));
        self::assertSame(
            ['<?php random_int(0, getrandmax()); \\random_int(1, 2); srand();'],
            $mago->fix(['<?php mt_rand(); \\rand(1, 2); mt_srand();'], '8.2', $rules),
        );
    }

    public function testNoReportForUnsafeRewrites(): void
    {
        $source = <<<'PHP'
            <?php
            /** @readonly */
            class Untyped { public $field; }
            /** @readonly */
            class Defaults { public int $field = 1; }
            /** @readonly */
            class Shared { public static int $field; }
            /** @readonly */
            class Promoted { public function __construct(public $field) {} }
            $a[foo()] = $a[foo()] ?? 1;
            $x = isset($a[$i = 1]) ? $a[$i = 1] : null;
            $f = function (): void { return; };
            $h = function () { return $outside ?? 1; };
            $g = function () use (/* keep */ $a) { return $a; };
            PHP;
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = [
            'symfony/assign_null_coalescing_to_coalesce_equal',
            'symfony/ternary_to_null_coalescing',
            'symfony/use_arrow_functions',
            'symfony/phpdoc_readonly_class_comment_to_keyword',
        ];
        self::assertSame([0], $mago->report([$source], '8.2', $rules));
    }
}
