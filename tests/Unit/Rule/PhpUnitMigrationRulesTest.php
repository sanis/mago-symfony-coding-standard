<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\RuleMap;

final class PhpUnitMigrationRulesTest extends TestCase
{
    private MagoWorkspace $workspace;

    protected function setUp(): void
    {
        $this->workspace = new MagoWorkspace(preset: 'phpunit-migration');
    }

    public function testOnlyOwnAssertionsAreRenamed(): void
    {
        $source = <<<'PHP'
            <?php
            class FooTest extends TestCase {
                public function testPath() {
                    $this->assertNotIsReadable($path);
                    static::assertNotIsWritable($path);
                    self::assertDirectoryNotExists($path);
                    self::assertFileNotExists($path);
                    self::assertDirectoryNotIsReadable($path);
                    self::assertFileNotIsReadable($path);
                    self::assertRegExp($pattern, $path);
                    self::assertNotRegExp($pattern, $path);
                    $foo->assertRegExp($pattern, $path);
                }
            }
            PHP;
        $expected = (new RuleMap('phpunit-migration'))->cases()->oracle->fix('php_unit_assert_new_names', $source);
        $fixed = $this->workspace->fix([$source], '8.3', ['symfony/php_unit_assert_new_names'])[0];
        self::assertSame($expected, $fixed);
        self::assertStringContainsString('$foo->assertRegExp(', $fixed);
    }

    public function testTheWritableAssertionsUseTheNamesInPhpUnit(): void
    {
        $source = '<?php class FooTest extends TestCase { function testPath() { self::assertDirectoryNotIsWritable($path); self::assertFileNotIsWritable($path); } }';
        $expected = '<?php class FooTest extends TestCase { function testPath() { self::assertDirectoryIsNotWritable($path); self::assertFileIsNotWritable($path); } }';
        self::assertSame([$expected], $this->workspace->fix([$source], '8.3', ['symfony/php_unit_assert_new_names']));
    }

    public function testTestPrefixWinsBeforeAttributeConversion(): void
    {
        $source = '<?php class FooTest extends TestCase { /** @test */ public function foo() {} }';
        $oracle = (new RuleMap('phpunit-migration'))->cases()->oracle;
        $expected = $oracle->fix('php_unit_attributes', $oracle->fix('php_unit_test_annotation', $source));
        $passes = $this->workspace->passes($source, '8.3', ['symfony/php_unit_test_annotation', 'symfony/php_unit_attributes']);
        self::assertSame([$expected], $passes);
        self::assertStringContainsString('function testFoo()', $expected);
        self::assertStringNotContainsString('#[', $expected);
    }

    public function testStaticCloneDependenciesFollowBothRenamesBeforeConversion(): void
    {
        $source = <<<'PHP'
            <?php
            class FooTest extends TestCase {
                /** @test */
                public function it_works() {}
                /**
                 * @depends clone<TAB>it_works
                 * @depends shallowClone<TAB>FooTest::it_works
                 */
                public static function testConsumer() {}
                /** @test */
                public function shallowClone() {}
                /** @depends shallowClone */
                public static function testPlainConsumer() {}
            }
            PHP;
        $rules = ['symfony/php_unit_test_annotation', 'symfony/php_unit_method_casing', 'symfony/php_unit_attributes'];
        $fixed = $this->workspace->fix([str_replace('<TAB>', "\t", $source)], '8.3', $rules)[0];

        self::assertStringContainsString('function testItWorks()', $fixed);
        self::assertStringContainsString("DependsUsingDeepClone('testItWorks')", $fixed);
        self::assertStringContainsString("DependsExternalUsingShallowClone(FooTest::class, 'testItWorks')", $fixed);
        self::assertStringContainsString('function testShallowClone()', $fixed);
        self::assertStringContainsString("Depends('testShallowClone')", $fixed);
    }

    public function testSecondPassUsesAnExistingImport(): void
    {
        $source = <<<'PHP'
            <?php
            namespace Example;
            use PHPUnit\Framework\Attributes\DataProvider;
            class FooTest extends TestCase {
                /** @dataProvider rows */
                public function testFoo($x) {}
            }
            PHP;
        $passes = $this->workspace->passes($source, '8.3', ['symfony/php_unit_attributes', 'symfony/fully_qualified_strict_types']);
        self::assertCount(2, $passes);
        self::assertStringContainsString('#[\PHPUnit\Framework\Attributes\DataProvider(', $passes[0]);
        self::assertStringContainsString("#[DataProvider('rows')]", $passes[1]);
    }

    public function testForceIncludesThisButNeverExternalProviders(): void
    {
        $source = <<<'PHP'
            <?php
            class FooTest extends TestCase {
                /**
                 * @dataProvider rows
                 * @dataProvider Other::more
                 */
                public function testFoo() {}
                #[\PHPUnit\Framework\Attributes\DataProviderExternal(Other::class, 'extra')]
                public function testBar() {}
                public function rows() { return $this->data; }
                public function more() {}
                public function extra() {}
            }
            PHP;
        $passes = $this->workspace->passes($source, '8.3', ['symfony/php_unit_data_provider_static']);
        self::assertSame([str_replace('public function rows', 'public static function rows', $source)], $passes);
    }

    public function testExistingPhpUnitAttributesKeepIgnoredMetadataInactive(): void
    {
        $sources = [
            '<?php /** @coversNothing */ #[\PHPUnit\Framework\Attributes\CoversClass(Example::class)] class FooTest extends TestCase {}',
            '<?php class FooTest extends TestCase { /** @requires PHP < 8 */ #[\PHPUnit\Framework\Attributes\Test] public function testFoo() {} }',
            <<<'PHP'
                <?php
                use PHPUnit\Framework\Attributes\Group as Category;
                class FooTest extends TestCase {
                    /** @dataProvider legacy */
                    #[Custom, Category('fast')]
                    public function testFoo() {}
                    public function legacy() {}
                }
                PHP,
        ];
        foreach (["DataProvider('active')", "DataProviderExternal(Other::class, 'active')", 'TestWith([1])', "TestWithJson('[1]')"] as $attribute) {
            foreach (['@dataProvider legacy', '@dataProvider Other::legacy', '@testWith [2]'] as $annotation) {
                $sources[] = <<<PHP
                    <?php
                    use PHPUnit\Framework\Attributes as A;
                    class FooTest extends TestCase {
                        /**
                         * @group example
                         * {$annotation}
                         */
                        #[A\\{$attribute}]
                        public function testFoo() {}
                        public function legacy() {}
                    }
                    PHP;
            }
        }

        self::assertSame(array_fill_keys(array_keys($sources), 0), $this->workspace->report($sources, '8.3', ['symfony/php_unit_attributes', 'symfony/php_unit_data_provider_static']));
    }

    public function testContradictoryAnnotationsPreserveTheWholeBlockInEitherOrder(): void
    {
        $sources = [];
        foreach ([
            ['@dataProvider rows', '@testWith [1]'],
            ['@dataProvider Other::rows', '@testWith [1]'],
            ['@small', '@medium'],
            ['@small', '@large'],
            ['@medium', '@large'],
            ['@coversNothing', '@covers Example'],
            ['@coversNothing', '@covers ExampleTrait'],
            ['@coversNothing', '@covers Example::run'],
            ['@coversNothing', '@covers ::run'],
        ] as [$first, $second]) {
            foreach ([[$first, $second], [$second, $first]] as [$a, $b]) {
                $block = "/**\n * @group example\n * {$a}\n * {$b}\n */";
                $sources[] = str_starts_with($first, '@dataProvider')
                    ? "<?php class FooTest extends TestCase { {$block} public function testFoo() {} }"
                    : "<?php {$block} class FooTest extends TestCase {}";
            }
        }

        self::assertSame(array_fill_keys(array_keys($sources), 0), $this->workspace->report($sources, '8.3', ['symfony/php_unit_attributes']));
    }

    public function testOnlyActiveAndCompleteLocalProviderReferencesBecomeStatic(): void
    {
        $source = <<<'PHP'
            <?php
            class FooTest extends TestCase {
                /** @testWith ["@dataProvider rows in text"] */
                public function testJson() {}
                /** Example @dataProvider rows */
                public function testDescription() {}
                /** @dataProvider rows extra */
                public function testIncomplete() {}
                /** @dataProvider rows */
                #[\PHPUnit\Framework\Attributes\DataProvider('active')]
                public function testAttribute() {}
                /** @dataProvider values() */
                public function testLocal() {}
                public function rows() { return $this->data; }
                public function active() {}
                public function values() {}
            }
            PHP;
        $expected = str_replace(['function active', 'function values'], ['static function active', 'static function values'], $source);
        self::assertSame([$expected], $this->workspace->passes($source, '8.3', ['symfony/php_unit_data_provider_static']));
    }

    public function testDependenciesFollowMethodCasingBeforeConversion(): void
    {
        $source = <<<'PHP'
            <?php
            class FooTest extends TestCase {
                public function test_one_a() {}
                /** @depends test_one_a */
                public function testConsumer() {}
                /** @depends clone FooTest::test_one_a */
                public function testClone() {}
                /** @depends shallowClone test_one_a */
                public function testShallowClone() {}
            }
            PHP;
        $passes = $this->workspace->passes($source, '8.3', ['symfony/php_unit_method_casing', 'symfony/php_unit_attributes']);
        self::assertCount(2, $passes);
        self::assertSame(str_replace('test_one_a', 'testOneA', $source), $passes[0]);
        self::assertStringContainsString("Depends('testOneA')", $passes[1]);
        self::assertStringContainsString("DependsExternalUsingDeepClone(FooTest::class, 'testOneA')", $passes[1]);
        self::assertStringContainsString("DependsUsingShallowClone('testOneA')", $passes[1]);

        $withoutCasing = $this->workspace->passes($source, '8.3', ['symfony/php_unit_attributes']);
        self::assertCount(1, $withoutCasing);
        self::assertStringContainsString("Depends('test_one_a')", $withoutCasing[0]);
        self::assertStringContainsString("DependsExternalUsingDeepClone(FooTest::class, 'test_one_a')", $withoutCasing[0]);
        self::assertStringContainsString("DependsUsingShallowClone('test_one_a')", $withoutCasing[0]);
    }

    public function testDependenciesConvertWhenTheCamelCaseNameIsTaken(): void
    {
        $source = <<<'PHP'
            <?php
            class FooTest extends TestCase {
                public function test_source() {}
                public function testSource() {}
                /** @depends test_source */
                public function testConsumer() {}
            }
            PHP;
        $passes = $this->workspace->passes($source, '8.3', ['symfony/php_unit_method_casing', 'symfony/php_unit_attributes']);
        self::assertCount(1, $passes);
        self::assertStringContainsString("Depends('test_source')", $passes[0]);
    }

    public function testAssertionsReachTheirFinalNames(): void
    {
        $source = <<<'PHP'
            <?php
            class FooTest extends TestCase {
                public function testFoo() {
                    $this->assertSame(true, is_null($a));
                    static::assertFalse(file_exists($file));
                    self::assertFalse(is_dir($dir));
                    self::assertFalse(is_readable($file));
                    self::assertFalse(is_writable($file));
                    self::assertFalse(is_long($n));
                    self::assertSame(1, \count($items));
                }
            }
            PHP;
        $passes = $this->workspace->passes($source, '8.3', ['symfony/php_unit_construct', 'symfony/php_unit_dedicate_assert']);
        self::assertCount(2, $passes);
        self::assertStringContainsString('static::assertFileDoesNotExist($file)', $passes[0]);
        self::assertStringContainsString('self::assertDirectoryDoesNotExist($dir)', $passes[0]);
        self::assertStringContainsString('self::assertIsNotReadable($file)', $passes[0]);
        self::assertStringContainsString('self::assertIsNotWritable($file)', $passes[0]);
        self::assertStringContainsString('self::assertIsNotInt($n)', $passes[0]);
        self::assertStringContainsString('self::assertCount(1, $items)', $passes[0]);
        self::assertStringContainsString('$this->assertNull($a)', $passes[1]);
    }

    public function testDedicatedAssertionsSkipUserFunctionsAcrossNamespaceBlocks(): void
    {
        $source = <<<'PHP'
            <?php
            namespace {
                function is_real($value) { return is_int($value); }
                function is_boolean($value) { return $value === 1; }
            }
            namespace App {
                function file_exists($value) { return false; }
                function count($items) { return 1; }
                function sizeof($items) { return 2; }
            }
            namespace App {
                class FooTest extends TestCase {
                    public function testFoo() {
                        self::assertTrue(is_real(1));
                        self::assertTrue(\is_boolean(1));
                        self::assertFalse(file_exists($path));
                        self::assertSame(1, count($items));
                        self::assertNotEquals(3, sizeof($items));
                        self::assertSame(2, \count($items));
                    }
                }
            }
            PHP;
        $expected = str_replace('assertSame(2, \count($items))', 'assertCount(2, $items)', $source);
        self::assertSame([$expected], $this->workspace->passes($source, '8.3', ['symfony/php_unit_dedicate_assert']));
    }

    public function testUnsupportedArgumentsAndNestedClassesAreLeftAlone(): void
    {
        $source = <<<'PHP'
            <?php
            class FooTest extends TestCase {
                public function testFoo() {
                    self::assertTrue(str_contains($s, $n));
                    self::assertTrue(is_int(value: $x));
                    self::assertTrue(is_int(...$args));
                    self::assertSame(2, count($items, COUNT_RECURSIVE));
                    new class {
                        public function foo() {
                            self::assertTrue(is_int($x));
                            self::assertRegExp($a, $b);
                        }
                    };
                }
            }
            PHP;
        self::assertSame([0], $this->workspace->report([$source], '8.3', ['symfony/php_unit_dedicate_assert', 'symfony/php_unit_assert_new_names']));
    }

    public function testMultilineParamSurvivesProviderConversion(): void
    {
        $source = <<<'PHP'
            <?php
            class FooTest extends TestCase {
                /**
                 * @param array{
                 *     id: int,
                 * } $row
                 * @dataProvider rows
                 */
                public function testFoo($row) {}
            }
            PHP;
        $expected = str_replace("     * @dataProvider rows\n     */", "     */\n    #[\\PHPUnit\\Framework\\Attributes\\DataProvider('rows')]", $source);
        self::assertSame([$expected], $this->workspace->passes($source, '8.3', ['symfony/php_unit_attributes']));
    }

    public function testVersionComparisonsAndAlternativesMigrateWithTheProvider(): void
    {
        $source = <<<'PHP'
            <?php
            /**
             * @requires PHP ^7.4 || ^8.1
             * @requires PHPUnit <>10.0.0
             * @requires extension json
             */
            class FooTest extends TestCase {
                /**
                 * @requires PHP <> 8.3.0
                 * @requires PHPUnit ^10.5 | ^11.0
                 * @requires extension redis <> 6.0.0
                 * @dataProvider rows
                 */
                public function testFoo($row) {}
            }
            PHP;
        $expected = (new RuleMap('phpunit-migration'))->cases()->oracle->fix('php_unit_attributes', $source);
        self::assertSame([$expected], $this->workspace->passes($source, '8.3', ['symfony/php_unit_attributes']));
    }

    public function testVersionConstraintsPassThroughWithTheProvider(): void
    {
        $source = <<<'PHP'
            <?php
            /**
             * @requires PHP >=
             * @requires PHPUnit ^10.5 ||
             */
            class FooTest extends TestCase {
                /**
                 * @requires PHP 8.3.*
                 * @requires PHPUnit 10.* || 11.*
                 * @dataProvider rows
                 */
                public function testFoo($row) {}
            }
            PHP;
        $expected = (new RuleMap('phpunit-migration'))->cases()->oracle->fix('php_unit_attributes', $source);
        self::assertSame([$expected], $this->workspace->passes($source, '8.3', ['symfony/php_unit_attributes']));
    }

    public function testCoversNamespacedFunction(): void
    {
        $source = '<?php /** @covers ::App\slugify */ class FooTest extends TestCase {}';
        $fixed = $this->workspace->fix([$source], '8.3', ['symfony/php_unit_attributes'])[0];
        self::assertStringContainsString("#[\\PHPUnit\\Framework\\Attributes\\CoversFunction('App\\\\slugify')]", $fixed);
    }

    public function testUsesNamespacedFunction(): void
    {
        $source = '<?php /** @uses ::App\normalize */ class FooTest extends TestCase {}';
        $fixed = $this->workspace->fix([$source], '8.3', ['symfony/php_unit_attributes'])[0];
        self::assertStringContainsString("#[\\PHPUnit\\Framework\\Attributes\\UsesFunction('App\\\\normalize')]", $fixed);
    }

    public function testUnsupportedMetadataPreventsPartialConversionOnClassesAndMethods(): void
    {
        $sources = [];
        foreach ([
            '@backupStaticProperties enabled',
            '@usesDefaultClass Example',
            '@excludeGlobalVariableFromBackup state',
            '@excludeStaticPropertyFromBackup Example::$state',
            '@requires extension redis>=5.0',
            '@requires extension redis< 6.0',
            '@requires extension redis ^6.0',
            '@requires extension redis ~6.0',
            '@requires extension redis 6|7',
            '@requires extension redis 6.0 || 7.0',
            '@requires extension redis 6.0-beta1',
            '@requires extension redis <>',
            '@group small',
            '@group MeDiUm',
            '@group LARGE',
        ] as $tag) {
            $block = "/**\n * @group example\n * {$tag}\n */";
            $sources[] = "<?php {$block} class FooTest extends TestCase {}";
            $sources[] = "<?php class FooTest extends TestCase { {$block} public function testFoo() {} }";
        }

        self::assertSame(array_fill_keys(array_keys($sources), 0), $this->workspace->report($sources, '8.3', ['symfony/php_unit_attributes']));
    }

    public function testAmbiguousOrMalformedMetadataStaysIntact(): void
    {
        $sources = [
            '<?php final /** @group example */ class FooTest extends TestCase {}',
            '<?php /** @covers \static */ class FooTest extends TestCase {}',
            '<?php /** @covers Bad-Name */ class FooTest extends TestCase {}',
            '<?php /** @requires PHP */ class FooTest extends TestCase {}',
            '<?php /** @requires PHPUnit */ class FooTest extends TestCase {}',
            '<?php /** @covers ::App\2bad */ class FooTest extends TestCase {}',
            '<?php /** @uses ::Bad-Name\normalize */ class FooTest extends TestCase {}',
            '<?php /** @covers Example::App\slugify */ class FooTest extends TestCase {}',
            '<?php /** @covers function */ class FooTest extends TestCase {}',
            '<?php namespace App; /** @covers Other */ class FooTest extends TestCase {}',
            '<?php class FooTest extends TestCase { /** @depends ::method */ public function testFoo() {} }',
            '<?php class FooTest extends TestCase { /** @backupGlobals maybe */ public function testFoo() {} }',
            '<?php class FooTest extends TestCase { /** @test */ public $property; }',
            "<?php /**\n * @small\n * @small\n */ class FooTest extends TestCase {}",
            "<?php /**\n * @coversDefaultClass Example\n * @covers ::foo\n */ class FooTest extends TestCase {}",
            <<<'PHP'
                <?php
                class FooTest extends TestCase {
                    /**
                     * @group example
                     * @testWith [1, 2]
                     *           [broken]
                     */
                    public function testFoo() {}
                }
                PHP,
        ];
        self::assertSame(array_fill_keys(array_keys($sources), 0), $this->workspace->report($sources, '8.3', ['symfony/php_unit_attributes']));
    }
}
