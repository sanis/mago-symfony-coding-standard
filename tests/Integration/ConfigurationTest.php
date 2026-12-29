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

    public function testThePresetChecksTheAbstractPrefixOnceAndExemptsTestCases(): void
    {
        $issues = (new MagoWorkspace())->issues([
            'Foo' => '<?php abstract class Foo {}',
            'FooTestCase' => '<?php abstract class FooTestCase {}',
        ], '8.5');

        self::assertSame(['symfony/abstract_class_prefix'], array_values(array_intersect($issues, ['class-name', 'symfony/abstract_class_prefix'])));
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

    public function testTheHeaderNeedsTextAndExplicitEnabling(): void
    {
        $source = ['Foo' => "<?php\n\nclass Foo {}\n"];
        $enable = "\n[linter.rules]\n\"symfony/header_comment\" = { enabled = true }\n";
        $plain = new MagoWorkspace();
        $plain->inDirectory(
            $source,
            '8.3',
            static function (string $directory) use ($plain): void {
                self::assertStringContainsString('but no enabled extension registers it', $plain->mago($directory, ['lint']));
            },
            $enable,
        );

        $configured = new MagoWorkspace(environment: ['SYMFONY_CS_HEADER_COMMENT_HEADER' => 'Example']);
        self::assertNotContains('symfony/header_comment', $configured->issues($source, '8.3'));
        $settings = $enable.<<<'TOML'
            [extension-hosts.symfony-coding-standard.environment]
            SYMFONY_CS_HEADER_COMMENT_HEADER = """
            Example

            © Contributors"""
            TOML;
        $written = $plain->inDirectory(
            $source,
            '8.3',
            static function (string $directory) use ($plain): void {
                $plain->mago($directory, ['lint', '--fix']);
                self::assertStringNotContainsString('symfony/license_header', $plain->mago($directory, ['lint', '--reporting-format', 'emacs']));
            },
            $settings,
        );
        self::assertSame("<?php\n\n/*\n * Example\n *\n * © Contributors\n */\n\nclass Foo {}\n", $written['Foo']);
    }

    public function testTheHeaderSurvivesOtherCommentRulesAndStrictTypesRemoval(): void
    {
        $workspace = new MagoWorkspace(environment: [
            'SYMFONY_CS_HEADER_COMMENT_HEADER' => 'Example',
            'SYMFONY_CS_HEADER_COMMENT_COMMENT_TYPE' => 'PHPDoc',
            'SYMFONY_CS_HEADER_COMMENT_SEPARATE' => 'top',
        ]);
        $sources = [
            'Foo' => '<?php declare(strict_types=1);namespace App; class Foo {}',
            'Bar' => '<?php /* old */ declare(strict_types=1);namespace App; class Bar {}',
        ];
        $rules = ['symfony/header_comment', 'symfony/declare_strict_types', 'symfony/blank_lines_before_namespace', 'symfony/phpdoc_summary'];
        $fixed = $workspace->fix($sources, '8.3', $rules);
        $formatted = $workspace->format($fixed, '8.3');
        self::assertSame("<?php\n\n/**\n * Example\n */\nnamespace App;\n\nclass Foo\n{\n}\n", $formatted['Foo']);
        self::assertSame(str_replace('Foo', 'Bar', $formatted['Foo']), $formatted['Bar']);
        self::assertSame(['Foo' => 0, 'Bar' => 0], $workspace->report($formatted, '8.3', $rules));
        self::assertContains('symfony/phpdoc_summary', $workspace->issues($formatted, '8.3'));

        $workspace = new MagoWorkspace(environment: [
            'SYMFONY_CS_HEADER_COMMENT_HEADER' => 'Example',
            'SYMFONY_CS_HEADER_COMMENT_COMMENT_TYPE' => 'PHPDoc',
        ]);
        $rules = ['symfony/header_comment', 'symfony/no_blank_lines_after_phpdoc', 'symfony/phpdoc_summary'];
        $fixed = $workspace->fix(['Foo' => "<?php\n/**\n * Class summary\n */\nclass Foo {}"], '8.3', $rules);
        self::assertSame("<?php\n\n/**\n * Example\n */\n\n/**\n * Class summary.\n */\nclass Foo {}", $fixed['Foo']);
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
