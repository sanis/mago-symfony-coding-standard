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
                    self::assertDirectoryNotIsWritable($path);
                    self::assertFileNotIsReadable($path);
                    self::assertFileNotIsWritable($path);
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
                #[\PHPUnit\Framework\Attributes\DataProviderExternal(Other::class, 'extra')]
                public function testFoo() {}
                public function rows() { return $this->data; }
                public function more() {}
                public function extra() {}
            }
            PHP;
        $passes = $this->workspace->passes($source, '8.3', ['symfony/php_unit_data_provider_static']);
        self::assertSame([str_replace('public function rows', 'public static function rows', $source)], $passes);
    }

    public function testAssertionsReachTheirFinalNames(): void
    {
        $source = <<<'PHP'
            <?php
            class FooTest extends TestCase {
                public function testFoo() {
                    $this->assertSame(true, is_null($a));
                    static::assertFalse(file_exists($file));
                    self::assertFalse(is_long($n));
                    self::assertSame(1, \count($items));
                }
            }
            PHP;
        $passes = $this->workspace->passes($source, '8.3', ['symfony/php_unit_construct', 'symfony/php_unit_dedicate_assert', 'symfony/php_unit_assert_new_names']);
        self::assertCount(2, $passes);
        self::assertStringContainsString('self::assertIsNotInt($n)', $passes[0]);
        self::assertStringContainsString('self::assertCount(1, $items)', $passes[0]);
        self::assertStringContainsString('$this->assertNull($a)', $passes[1]);
        self::assertStringContainsString('static::assertFileDoesNotExist($file)', $passes[1]);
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

    public function testAmbiguousOrMalformedMetadataStaysIntact(): void
    {
        $sources = [
            '<?php final /** @group example */ class FooTest extends TestCase {}',
            '<?php /** @covers \static */ class FooTest extends TestCase {}',
            '<?php /** @covers Bad-Name */ class FooTest extends TestCase {}',
            '<?php /** @requires PHP >= */ class FooTest extends TestCase {}',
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
