<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\PhpUnit\TestMethods;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/** Renames whose `@depends` tags share a docblock take a pass each. */
final class PhpUnitDependsPassesTest extends TestCase
{
    public function testCamelCasePreservesTheDependencyClassName(): void
    {
        self::assertSame('Foo_Bar_Test::testMyApp', TestMethods::camelCase('Foo_Bar_Test::test_my_app'));
    }

    /** @param list<string> $rules */
    #[DataProvider('renames')]
    public function testEveryPassLeavesEachTagNamingItsMethod(array $rules, string $expected, string $input): void
    {
        $passes = (new MagoWorkspace())->passes($input, '8.3', $rules);

        self::assertGreaterThan(1, count($passes));
        foreach ($passes as $code) {
            preg_match_all('/function (\w+)/', $code, $methods);
            preg_match_all('/@depends (?:clone )?(?:FooTest::)?(\w+)/', $code, $depends);
            self::assertSame(array_slice($methods[1], 0, 3), $depends[1], $code);
        }

        self::assertSame($expected, $passes[count($passes) - 1]);
    }

    /** @return iterable<string, array{list<string>, string, string}> the rules, the expected code and the code */
    public static function renames(): iterable
    {
        $file = static function (string $tag, string ...$names): string {
            [$one, $two, $three] = $names;
            $methods = '';
            foreach ($names as $name) {
                $methods .= "$tag    public function $name(): void\n    {\n    }\n\n";
            }

            return "<?php\n\nclass FooTest extends TestCase\n{\n$methods    /**\n     * @depends $one\n     * @depends clone $two\n     * @depends FooTest::$three\n     */\n    public function testAll(): void\n    {\n    }\n}\n";
        };
        $casing = 'symfony/php_unit_method_casing';
        $prefix = 'symfony/php_unit_test_annotation';

        yield 'the casing' => [
            [$casing],
            $file('', 'testOneA', 'testTwoB', 'testThreeC'),
            $file('', 'test_one_a', 'test_two_b', 'test_three_c'),
        ];
        yield 'the prefix' => [
            [$prefix],
            $file("    /** */\n", 'testOne_a', 'testTwo_b', 'testThree_c'),
            $file("    /** @test */\n", 'one_a', 'two_b', 'three_c'),
        ];
        yield 'both' => [
            [$casing, $prefix],
            $file("    /** */\n", 'testOneA', 'testTwoB', 'testThreeC'),
            $file("    /** @test */\n", 'one_a', 'two_b', 'three_c'),
        ];
    }
}
