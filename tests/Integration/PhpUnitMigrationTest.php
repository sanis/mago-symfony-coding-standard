<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PhpCsFixer\Tests\Fixer\PhpUnit\PhpUnitAssertNewNamesFixerTest;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\RuleMap;
use Sanis\MagoSymfony\Tests\Stress\Inputs;

final class PhpUnitMigrationTest extends TestCase
{
    private const SOURCE = <<<'PHP'
        <?php

        namespace Example;

        use PHPUnit\Framework\TestCase;

        final class ExampleTest extends TestCase
        {
            /**
             * @test
             * @dataProvider values
             */
            public function integer($number): void
            {
                self::assertTrue(is_int($number));
                self::assertRegExp('/^1$/', (string) $number);
            }

            public function values(): iterable
            {
                yield [1];
            }
        }
        PHP;

    public function testOnlyTheAdditionalPresetEnablesTheFourRules(): void
    {
        $map = new RuleMap('phpunit-migration');
        $codes = array_merge(...array_column($map->entries, 'rules'));
        $sources = ['ExampleTest' => self::SOURCE];
        self::assertCount(4, $codes);
        self::assertSame([], array_intersect($codes, (new MagoWorkspace())->issues($sources, '8.3')));
        self::assertSame([], array_diff($codes, $map->workspace()->issues($sources, '8.3')));

        $safe = $map->workspace()->fix($sources, '8.3', $codes, safety: [])['ExampleTest'];
        self::assertStringContainsString('#[\PHPUnit\Framework\Attributes\DataProvider(', $safe);
        self::assertStringContainsString('public function values()', $safe);
        self::assertStringContainsString('self::assertTrue(is_int(', $safe);
        self::assertStringContainsString('self::assertRegExp(', $safe);
    }

    public function testWithoutThePresetPhpdocCleanupStillPrecedesMethodCasing(): void
    {
        $source = <<<'PHP'
            <?php
            class FooTest extends TestCase {
                public function test_one(): void {}
                /**
                 * @depends test_one
                 * @return void
                 */
                public function testConsumer(): void {}
            }
            PHP;
        $cleaned = str_replace("     * @return void\n", '', $source);
        $passes = (new MagoWorkspace())->passes($source, '8.3', ['symfony/php_unit_method_casing', 'symfony/no_superfluous_phpdoc_tags']);

        self::assertSame([$cleaned, str_replace('test_one', 'testOne', $cleaned)], $passes);
    }

    public function testThePresetsSettleAndTheMigratedTestRuns(): void
    {
        $workspace = new MagoWorkspace(preset: 'phpunit-migration');
        $fixed = $workspace->recipe(['ExampleTest' => self::SOURCE], '8.3');
        self::assertSame($fixed, $workspace->recipe($fixed, '8.3'));
        $source = $fixed['ExampleTest'];
        self::assertStringContainsString('function testInteger(', $source);
        self::assertStringContainsString('static function values()', $source);
        self::assertStringContainsString("#[\\PHPUnit\\Framework\\Attributes\\DataProvider('values')]", $source);
        self::assertStringContainsString('self::assertIsInt($number)', $source);
        self::assertStringContainsString('self::assertMatchesRegularExpression(', $source);
        self::assertStringNotContainsString('@dataProvider', $source);

        $workspace->inDirectory($fixed, '8.3', static function (string $directory): void {
            $command = [PHP_BINARY, dirname(__DIR__, 2).'/vendor/bin/phpunit', '--no-configuration', '--do-not-cache-result', $directory.'/src/ExampleTest.php'];
            exec(implode(' ', array_map(escapeshellarg(...), $command)), $output, $status);
            self::assertSame(0, $status, implode("\n", $output));
            self::assertStringContainsString('1 test, 2 assertions', implode("\n", $output));
        });
    }

    #[RequiresPhp('>= 8.5.0')]
    public function testStressIncludesBothMigrationPresetsWhenSelected(): void
    {
        $inputs = new Inputs(['list_syntax', 'php_unit_assert_new_names']);
        self::assertSame(['php-migration', 'phpunit-migration'], $inputs->presets);
        $examples = [
            'list_syntax' => '<?php $a = list($a, $b) = $a; [$b] = $a;',
            'php_unit_assert_new_names' => iterator_to_array(PhpUnitAssertNewNamesFixerTest::provideFixCases())[0][1],
        ];
        foreach ($examples as $rule => $source) {
            self::assertContains($source, $inputs->ofRule[$rule]);
            self::assertContains($source, $inputs->common);
        }
    }
}
