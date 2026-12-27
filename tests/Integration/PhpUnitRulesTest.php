<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/** The PHPUnit rules run together with the rest of the configuration, which the harness never does. */
final class PhpUnitRulesTest extends TestCase
{
    #[DataProvider('files')]
    public function testTheShippedConfigurationSettles(string $expected, string $input): void
    {
        $mago = new MagoWorkspace();

        $result = $mago->recipe(['FooTest' => $input], '8.3')['FooTest'];

        self::assertSame($expected, $result);
        self::assertSame($expected, $mago->recipe(['FooTest' => $result], '8.3')['FooTest']);
        self::assertSame([], $mago->issues(['FooTest' => $result], '8.3'));
    }

    /** @return iterable<string, array{string, string}> the expected code and the code */
    public static function files(): iterable
    {
        $file = static fn (string $body): string => "<?php\n\nfinal class FooTest extends TestCase\n{\n$body}\n";

        yield 'visibility and modifier order change the same method' => [
            $file("    protected static function setUp(): void\n    {\n    }\n\n    protected function tearDown(): void\n    {\n    }\n"),
            $file("    static function setUp(): void\n    {\n    }\n\n    public function tearDown(): void\n    {\n    }\n"),
        ];

        yield 'the prefix, the casing and @depends' => [
            $file("    public function testItWorks(): void\n    {\n    }\n\n    /**\n     * @depends testItWorks\n     */\n    public function testAndMore(): void\n    {\n    }\n"),
            $file("    /** @test */\n    public function it_works(): void\n    {\n    }\n\n    /**\n     * @test\n     * @depends it_works\n     */\n    public function and_more(): void\n    {\n    }\n"),
        ];

        yield 'assertions and mocks over several lines' => [
            $file("    public function testIt(): void\n    {\n        \$this->assertTrue(\n            \$a,\n        );\n        \$mock\n            ->method('a')\n            ->willReturn(\n                [1, 2],\n            );\n    }\n"),
            $file("    public function testIt(): void\n    {\n        \$this->assertSame(\n            true,\n            \$a\n        );\n        \$mock\n            ->method('a')\n            ->will(\$this->returnValue(\n                [1, 2]\n            ));\n    }\n"),
        ];
    }

    /** What upstream would break, so that no rule touches or reports it. */
    #[DataProvider('untouched')]
    public function testLeavesAlone(string $code): void
    {
        $rules = [
            'symfony/php_unit_construct',
            'symfony/php_unit_method_casing',
            'symfony/php_unit_mock_short_will_return',
            'symfony/php_unit_test_annotation',
        ];
        $mago = new MagoWorkspace();

        self::assertSame($code, $mago->fix(['FooTest' => $code], '8.3', $rules)['FooTest']);
        self::assertSame(0, $mago->report(['FooTest' => $code], '8.3', $rules)['FooTest']);
    }

    /** @return iterable<string, array{string}> */
    public static function untouched(): iterable
    {
        $file = static fn (string $body): array => ["<?php\n\nclass FooTest extends TestCase\n{\n$body}\n"];

        yield 'a method named in an attribute' => $file("    public function test_foo(): void\n    {\n    }\n\n    #[Depends('test_foo')]\n    public function testBar(): void\n    {\n    }\n");
        yield 'a method the class calls' => $file("    /** @test */\n    public function foo(): void\n    {\n    }\n\n    public function testBar(): void\n    {\n        \$this->foo();\n    }\n");
        yield 'a dependency that keeps its name' => $file("    public function test_foo(): void\n    {\n    }\n\n    public function testFoo(): void\n    {\n    }\n\n    /** @depends test_foo */\n    public function testBar(): void\n    {\n    }\n");
        yield 'an assertion the class declares' => $file("    public function testIt(): void\n    {\n        \$this->assertSame(true, \$a);\n    }\n\n    private function assertSame(\$a, \$b): void\n    {\n    }\n");
        yield 'a stub the class declares' => $file("    public function testIt(): void\n    {\n        \$m->will(\$this->returnValue(1));\n    }\n\n    private function returnValue(\$a): void\n    {\n    }\n");
        yield 'a call on the stub' => $file("    public function testIt(): void\n    {\n        \$m->will(\$this->returnValue(1)->once());\n    }\n");
        yield 'a second argument of will()' => $file("    public function testIt(): void\n    {\n        \$m->will(\$this->returnValue(1), 2);\n    }\n");
        yield 'a named argument' => $file("    public function testIt(): void\n    {\n        \$this->assertSame(true, actual: \$a);\n    }\n");
        yield 'unpacked arguments' => $file("    public function testIt(): void\n    {\n        \$this->assertSame(true, ...\$a);\n    }\n");
        yield 'a name that is taken' => $file("    /** @test */\n    public function foo(): void\n    {\n    }\n\n    public function testFoo(): void\n    {\n    }\n");
        yield 'a magic method' => $file("    /** @test */\n    public function __construct()\n    {\n    }\n");
        yield 'another tag that starts the same' => $file("    /** @testdox it works */\n    public function helper(): void\n    {\n    }\n");
        yield 'a dependency of another class' => $file("    /** @depends Other::foo */\n    public function testIt(): void\n    {\n    }\n");
        yield 'a method of an anonymous class' => $file("    public function testIt(): void\n    {\n        new class {\n            public function test_it(): void\n            {\n            }\n        };\n    }\n");
    }
}
