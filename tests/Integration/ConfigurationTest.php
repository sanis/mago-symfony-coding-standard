<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\PageMap;
use Sanis\MagoSymfony\Tests\Compatibility\RuleMap;
use Sanis\MagoSymfony\Tests\Compatibility\Status;

/**
 * The harness picks rules with `--only`, which runs them whether or not
 * `config/mago.toml` switches them on. These tests check the file itself.
 */
#[RequiresPhp('>= 8.5')]
final class ConfigurationTest extends TestCase
{
    /** Rules about Mago itself, which say nothing about the code's style. */
    private const ABOUT_THE_TOOL = ['ineffective-format-ignore-next', 'ineffective-format-ignore-region'];

    public function testExactlyTheRulesOfTheMapAreOn(): void
    {
        $mapped = self::ABOUT_THE_TOOL;
        foreach ((new RuleMap())->entries as $entry) {
            if (Status::Builtin === $entry->status) {
                $mapped = [...$mapped, ...$entry->rules];
            }
        }

        foreach ((new PageMap())->items() as $item) {
            if (Status::Builtin === $item->own?->status) {
                $mapped = [...$mapped, ...$item->own->rules];
            }
        }

        $mapped = array_values(array_unique($mapped));
        sort($mapped);

        self::assertSame($mapped, (new MagoWorkspace())->activeRules('8.5'));
    }

    public function testEachMappedRuleRunsFromTheLowestVersionTheMapNames(): void
    {
        $mago = new MagoWorkspace();
        $active = [];
        foreach ((new RuleMap())->entries as $fixer => $entry) {
            if (Status::Builtin !== $entry->status) {
                continue;
            }

            $php = $entry->php ?? '8.1';
            $active[$php] ??= $mago->activeRules($php);

            self::assertSame([], array_diff($entry->rules, $active[$php]), sprintf('%s on PHP %s', $fixer, $php));
        }
    }

    /** Programs whose fixes once broke them or changed what they print. */
    public function testTheRecipeKeepsWhatProgramsDo(): void
    {
        $programs = [
            'ok' => <<<'PHP'
                <?php

                trait HasX
                {
                    protected int $x = 0;
                }

                final class A
                {
                    use HasX;

                    protected int $x = 0;
                }

                echo 'ok';

                PHP,
            'Foo' => <<<'PHP'
                <?php

                $t = 'foo';
                $t[0] = $t[0] & "\x5F";
                echo $t;

                PHP,
            '7,2,3 2' => <<<'PHP'
                <?php

                $a = [1, 2, 3];
                $i = 0;
                $a[$i++] = $a[$i++] + 5;
                echo implode(',', $a), ' ', $i;

                PHP,
            'declared' => <<<'PHP'
                <?php

                if (function_exists('my_poly')) {
                    echo 'exists';

                    return;
                } else {
                    function my_poly()
                    {
                        return 1;
                    }
                }

                echo 'declared';

                PHP,
            'equal' => <<<'PHP'
                <?php

                function reset_first(array &$values): int
                {
                    $values[0] = 2;

                    return 1;
                }

                $values = [1];
                echo $values[0] === reset_first($values) ? 'equal' : 'changed';

                PHP,
            'Maker' => <<<'PHP'
                <?php

                final class Maker
                {
                    public static function make(): \Closure
                    {
                        return static fn (object $made): Maker => $made;
                    }
                }

                final class Other
                {
                }

                echo get_class(\Closure::bind(Maker::make(), null, Other::class)(new Maker()));

                PHP,
            'checked' => <<<'PHP'
                <?php

                final class Checker
                {
                    public function assertSame(mixed $expected, mixed $actual): void
                    {
                        echo 'checked';
                    }

                    public function testIt(): void
                    {
                        $this->assertSame(null, null);
                    }
                }

                (new Checker())->testIt();

                PHP,
        ];

        $results = (new MagoWorkspace())->recipe(array_values($programs), '8.5');

        foreach (array_keys($programs) as $i => $printed) {
            self::assertSame($printed, self::execute($results[$i]));
        }
    }

    public function testAPlainFixKeepsAShortOpeningTagRunnable(): void
    {
        $mago = new MagoWorkspace();
        $results = $mago->fix(["<?echo 'short';\n"], '8.5', $mago->activeRules('8.5'), safety: []);

        self::assertSame('short', self::execute($results[0]));
    }

    public function testTheExtensionRulesRunWithoutBeingAskedFor(): void
    {
        $code = <<<'PHP'
            <?php

            class Foo
            {
                /**
                 * @return void
                 * @param int $count
                 *
                 *
                 * @param string $name Its name
                 */
                public function bar(int $count, $name): void {}
            }

            PHP;

        $codes = (new MagoWorkspace())->issues(['Foo' => $code], '8.4');

        self::assertContains('symfony/phpdoc_order', $codes);
        self::assertContains('symfony/phpdoc_separation', $codes);
        self::assertContains('symfony/no_superfluous_phpdoc_tags', $codes);
    }

    private static function execute(string $code): string
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'mago-symfony-');
        file_put_contents($file, $code);
        $output = (string) shell_exec(escapeshellarg(PHP_BINARY).' -d short_open_tag=1 '.escapeshellarg($file).' 2>&1');
        unlink($file);

        return $output;
    }
}
