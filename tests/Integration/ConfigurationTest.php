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
#[RequiresPhp('>= 8.5.0')]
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

    public function testTheRulesForThePageThatAreOffByDefaultStayQuiet(): void
    {
        $source = <<<'PHP'
            <?php

            namespace App;

            /** A. */
            enum ModeEnum
            {
                case is_on;
            }

            final class Missing extends \RuntimeException
            {
            }

            final class ExampleTest extends \PHPUnit\Framework\TestCase
            {
                private function find($found): void
                {
                }

                public function testIt(): void
                {
                }

                private $late;

                protected function setUp(): void
                {
                }
            }

            /**
             * @experimental
             *
             * @param non-empty-string $name
             *
             * @return void
             */
            function fail($name, $value)
            {
                if ($name) {
                    throw new \LogicException('the `x` option of '.$value::class);
                }

                throw new \LogicException('the option is missing');
            }

            function find($found)
            {
                if ($found) {
                    return 1;
                }

                return;
            }

            PHP;

        $codes = (new MagoWorkspace())->issues(['Example' => $source], '8.5');
        $reported = array_values(array_unique(array_intersect($codes, [
            'symfony/class_member_order',
            'symfony/enum_case_name',
            'symfony/exception_message_capital',
            'symfony/exception_message_debug_type',
            'symfony/exception_message_dot',
            'symfony/exception_message_quotes',
            'symfony/exception_message_sprintf',
            'symfony/exception_suffix',
            'symfony/license_header',
            'symfony/method_visibility_order',
            'symfony/no_enum_suffix',
            'symfony/phpdoc_one_line',
            'symfony/phpdoc_reference_tags',
            'symfony/phpdoc_reference_types',
            'symfony/phpdoc_return_void',
            'symfony/return_null',
            'symfony/test_helper_void_return',
            'symfony/test_void_return',
        ])));
        sort($reported);

        self::assertSame(
            [
                'symfony/class_member_order',
                'symfony/enum_case_name',
                'symfony/exception_message_capital',
                'symfony/exception_message_dot',
                'symfony/exception_message_quotes',
                'symfony/exception_suffix',
                'symfony/no_enum_suffix',
                'symfony/phpdoc_one_line',
                'symfony/phpdoc_return_void',
                'symfony/return_null',
                'symfony/test_void_return',
            ],
            $reported,
        );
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
            'g g inner ' => <<<'PHP'
                <?php

                function labels($a, $b)
                {
                    if ($a) if ($b) l: echo 'g ';
                    if ($a) return; else m: echo '';
                }

                function dangling($a, $b)
                {
                    if ($a) if ($b) echo 'inner '; else {} else echo 'outer ';
                }

                labels(false, false);
                if (true):
                    labels(true, false);
                endif;
                dangling(true, false);
                dangling(true, true);

                PHP,
            'ran 0 no,three,two,three,' => <<<'PHP'
                <?php

                function pick($a)
                {
                    foreach ([] as $b)
                        if ($a) continue;
                        else echo 'never';

                    if ($a) {
                        $a or exit;
                    } else {
                        echo 'no,';
                    }

                    if ($a == 1) return; else if ($a == 2): echo 'two,'; else: echo 'three,'; endif;
                    return;
                }

                $i = 0;
                do $i++; while ($i < 0);
                echo 'ran ', count([]) === 0 ? '0 ' : '1 ';
                pick(0);
                pick(2);
                pick(3);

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

    /** The two checks of the README's CI: `mago format --check` and `mago lint`. */
    public function testTheRecipeSettlesGroupedAttributesForBothChecks(): void
    {
        $sources = [
            'Post' => <<<'PHP'
                <?php

                #[ORM\Entity, ORM\Table(
                    name: 'post',
                    indexes: [
                        new ORM\Index(name: 'title'),
                    ],
                )]
                final class Post
                {
                }

                PHP,
            'show' => <<<'PHP'
                <?php

                function show(#[MapEntity, Autowire(
                    service: 'posts',
                )] object $post): void
                {
                }

                PHP,
        ];

        $mago = new MagoWorkspace();
        $results = $mago->recipe($sources, '8.5');

        self::assertSame($results, $mago->format($results, '8.5'));
        self::assertSame([], $mago->issues($results, '8.5'));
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

    /** The README's example of the option, against the shipped configuration. */
    public function testTheReadmeExampleOfAnOptionKeepsMixedTags(): void
    {
        $readme = (string) file_get_contents(dirname(__DIR__, 2).'/README.md');
        preg_match('/^\[extension-hosts\.symfony-coding-standard\.environment\]\n(\w+) = "(\w+)"$/m', $readme, $example);
        if (!isset($example[1], $example[2])) {
            self::fail('README.md has no example of an option.');
        }

        $source = "<?php\n\nclass Foo\n{\n    /**\n     * @param mixed \$bar\n     */\n    public function set(\$bar): void\n    {\n    }\n}\n";
        $code = 'symfony/no_superfluous_phpdoc_tags';

        self::assertContains($code, (new MagoWorkspace())->issues(['Foo' => $source], '8.2'));
        self::assertNotContains($code, (new MagoWorkspace(environment: [$example[1] => $example[2]]))->issues(['Foo' => $source], '8.2'));
    }

    public function testAMisspelledOptionStopsTheRun(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Unknown option "SYMFONY_CS_ALOW_MIXED"');

        (new MagoWorkspace(environment: ['SYMFONY_CS_ALOW_MIXED' => 'true']))->issues(['Foo' => "<?php\n"], '8.2');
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
