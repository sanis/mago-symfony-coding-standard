<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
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

        yield 'another object and another string name the method' => [
            $file("    public function testCreates(): void\n    {\n        \$this->service->creates();\n    }\n\n    public function testLogin(): void\n    {\n        \$this->client->submitForm('login');\n    }\n\n    public function testSaves(): void\n    {\n        \$this->parent->saves();\n    }\n"),
            $file("    /** @test */\n    public function creates(): void\n    {\n        \$this->service->creates();\n    }\n\n    /** @test */\n    public function login(): void\n    {\n        \$this->client->submitForm('login');\n    }\n\n    /** @test */\n    public function saves(): void\n    {\n        \$this->parent->saves();\n    }\n"),
        ];

        yield 'assertions and mocks over several lines' => [
            $file("    public function testIt(): void\n    {\n        \$this->assertTrue(\n            \$a,\n        );\n        \$mock\n            ->method('a')\n            ->willReturn(\n                [1, 2],\n            );\n    }\n"),
            $file("    public function testIt(): void\n    {\n        \$this->assertSame(\n            true,\n            \$a\n        );\n        \$mock\n            ->method('a')\n            ->will(\$this->returnValue(\n                [1, 2]\n            ));\n    }\n"),
        ];
    }

    /** `method-name` still reports the snake_case names that have to stay. */
    #[DataProvider('keptNames')]
    public function testKeepsNamesApartAndDependenciesInPlace(string $expected, string $input): void
    {
        $mago = new MagoWorkspace();

        $result = $mago->recipe(['FooTest' => $input], '8.3')['FooTest'];

        self::assertSame($expected, $result);
        self::assertSame($expected, $mago->recipe(['FooTest' => $result], '8.3')['FooTest']);
    }

    /** @return iterable<string, array{string, string}> the expected code and the code */
    public static function keptNames(): iterable
    {
        $file = static fn (string ...$methods): string => "<?php\n\nfinal class FooTest extends TestCase\n{\n".implode("\n", $methods)."}\n";
        $method = static fn (string $name, string $before = '', string $body = ''): string => "$before    public function $name(): void\n    {\n$body    }\n";
        $tag = "    /** @test */\n";
        $depends = static fn (string $on): string => "    /**\n     * @depends $on\n     */\n";

        $consumer = static fn (string $name): string => $depends($name)."    public static function testConsumer(): void\n    {\n    }\n";
        yield 'a static consumer follows both renames' => [
            $file($method('testItWorks'), $consumer('testItWorks')),
            $file($method('it_works', $tag), $consumer('it_works')),
        ];

        // The names are those PHP-CS-Fixer's two fixers give, run in order.
        yield 'a prefix to come takes the name' => [
            $file($method('testItWorks'), $method('test_it_works')),
            $file($method('itWorks', $tag), $method('test_it_works')),
        ];
        yield 'a prefix to come takes the name of an earlier method' => [
            $file($method('test_it_works'), $method('testItWorks')),
            $file($method('test_it_works'), $method('itWorks', $tag)),
        ];
        yield 'a prefix and then the casing take the name' => [
            $file($method('test_it_works'), $method('testItWorks')),
            $file($method('test_it_works'), $method('it_works', $tag)),
        ];
        yield 'the casing takes the name from a method to be prefixed' => [
            $file($method('testIt_works'), $method('testItWorks')),
            $file($method('it_works', $tag), $method('test_it_works')),
        ];

        yield 'the dependency of a method kept by an attribute' => [
            $file($method('testOne'), $method('test_two', $depends('testOne')), $method('testThree', "    #[Depends('test_two')]\n")),
            $file($method('test_one'), $method('test_two', $depends('test_one')), $method('testThree', "    #[Depends('test_two')]\n")),
        ];
        yield 'the dependency of a method kept by a call' => [
            $file($method('testOne'), $method('two', "    /**\n     * @test\n     *\n     * @depends testOne\n     */\n"), $method('testThree', '', "        \$this->two();\n")),
            $file($method('one', $tag), $method('two', "    /**\n     * @test\n     * @depends one\n     */\n"), $method('testThree', '', "        \$this->two();\n")),
        ];
        yield 'a dependency kept under the class name' => [
            $file($method('test_foo'), $method('testBar', $depends('FooTest::test_foo'), "        \$this->test_foo();\n")),
            $file($method('test_foo'), $method('testBar', $depends('FooTest::test_foo'), "        \$this->test_foo();\n")),
        ];
        $attribute = "    #[PHPUnit\\Framework\\Attributes\\Test]\n";
        $flagged = static fn (string $on, string $type): string => "    /**\n     * @depends $on\n     *\n     * @param $type \$a the flag\n     */\n";
        yield 'a dependency the casing rule renames, on a tagged method' => [
            $file($method('itWorks', $attribute), $method('testGoesOn', "    /**\n     * @depends itWorks\n     */\n")),
            $file($method('it_works', $attribute), $method('goes_on', "    /**\n     * @test\n     * @depends it_works\n     */\n")),
        ];
        yield 'a dependency the casing rule renames, in a docblock another rule fixes' => [
            $file($method('itWorks', $attribute), str_replace('()', '($a)', $method('testGoesOn', $flagged('itWorks', 'bool')))),
            $file($method('it_works', $attribute), str_replace('()', '($a)', $method('test_goes_on', $flagged('it_works', 'boolean')))),
        ];
        yield 'a dependency on a method that is prefixed a pass later' => [
            $file($method('testIt_works'), $method('testItWorks'), $method('testGoesOn', $depends('FooTest::testItWorks'))),
            $file($method('testIt_works'), $method('it_works', $tag), $method('goes_on', "    /**\n     * @test\n     * @depends FooTest::it_works\n     */\n")),
        ];
        yield 'a dependency renamed before the method it names' => [
            $file(
                $method('testFirst'),
                str_replace('()', '($a = true)', $method('itWorks', $flagged('testFirst', 'bool').$attribute)),
                $method('testGoesOn', $depends('itWorks')),
            ),
            $file(
                $method('test_first'),
                str_replace('()', '($a = true)', $method('it_works', $flagged('test_first', 'boolean').$attribute)),
                $method('testGoesOn', $depends('it_works')),
            ),
        ];
        yield 'a dependency beside a helper that looks like the method it names' => [
            $file($method('testLogin'), $method('log_in'), str_replace('()', '($a)', $method('testLogsOut', $flagged('testLogin', 'bool')))),
            $file($method('login', $tag), $method('log_in'), str_replace('()', '($a)', $method('testLogsOut', $flagged('login', 'boolean')))),
        ];
        yield 'a dependency on a name that starts with a capital Test' => [
            $file($method('testCapital', $attribute), $method('testFour', $depends('testCapital'))),
            $file($method('TestCapital', $attribute), $method('four', "    /**\n     * @test\n     * @depends TestCapital\n     */\n")),
        ];
        yield 'a dependency whose name is one underscore from its own method' => [
            $file(str_replace('()', '($a)', $method('testIt_works', $flagged('testItWorks', 'bool'))), $method('testItWorks')),
            $file(
                str_replace('()', '($a)', $method('testIt_works', "    /**\n     * @test\n     * @depends it_works\n     *\n     * @param boolean \$a the flag\n     */\n")),
                $method('it_works', $tag),
            ),
        ];
        yield 'several dependencies of one docblock, all renamed' => [
            $file($method('testOneA'), $method('testTwoB'), $method('testAll', "    /**\n     * @depends clone testOneA\n     * @depends FooTest::testTwoB\n     */\n")),
            $file($method('one_a', $tag), $method('two_b', $tag), $method('testAll', "    /**\n     * @depends clone one_a\n     * @depends FooTest::two_b\n     */\n")),
        ];
        yield 'a dependency of a method that only an attribute makes a test' => [
            $file($method('testOne'), $method('checks', $depends('testOne').$attribute)),
            $file($method('one', $tag), $method('checks', $depends('one').$attribute)),
        ];
        yield 'a dependency on an inherited method' => [
            $file($method('testTwo', $depends('testItWorks'))),
            $file($method('testTwo', $depends('it_works'))),
        ];
        yield 'a dependency renamed under the class name' => [
            $file($method('testOne'), $method('testTwo', $depends('FooTest::testOne'))),
            $file($method('one', $tag), $method('testTwo', $depends('FooTest::one'))),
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

    /** PHP finds a called method in any case, so only a string holds back a change of case. */
    public function testChangesTheCaseOfACalledMethod(): void
    {
        $file = static fn (string $name): string => "<?php\n\nclass FooTest extends TestCase\n{\n    #[\\PHPUnit\\Framework\\Attributes\\Test]\n    public function $name(): void\n    {\n    }\n\n    public function testLogsOut(): void\n    {\n        \$this->UserLogsIn();\n    }\n}\n";
        $mago = new MagoWorkspace();

        self::assertSame($file('userLogsIn'), $mago->fix(['FooTest' => $file('UserLogsIn')], '8.3', ['symfony/php_unit_method_casing'])['FooTest']);
    }

    public function testRenamesAMethodThatIsTheDataProviderOfAnotherClass(): void
    {
        $file = static fn (string $name): string => "<?php\n\nclass FooTest extends TestCase\n{\n    /** @dataProvider Other::test_cases */\n    public function testIt(\$a): void\n    {\n    }\n\n    public function $name(): void\n    {\n    }\n}\n";
        $mago = new MagoWorkspace();

        self::assertSame($file('testCases'), $mago->fix(['FooTest' => $file('test_cases')], '8.3', ['symfony/php_unit_method_casing'])['FooTest']);
    }

    /** PHPUnit reads a tag's value after spaces or tabs. */
    public function testFollowsADependencyAfterATab(): void
    {
        $file = static fn (string $tag, string $name): string => "<?php\n\nclass FooTest extends TestCase\n{\n    /**$tag */\n    public function $name(): void\n    {\n    }\n\n    /**\n     * @depends\t$name\n     */\n    public function testTwo(): void\n    {\n    }\n}\n";
        $mago = new MagoWorkspace();

        self::assertSame($file('', 'testOne'), $mago->fix(['FooTest' => $file(' @test', 'one')], '8.3', ['symfony/php_unit_test_annotation'])['FooTest']);
    }

    #[TestWith(['php_unit_method_casing', '', 'test_one', 'testOne'])]
    #[TestWith(['php_unit_method_casing', '', 'test_amount_€', 'testAmount€'])]
    #[TestWith(['php_unit_method_casing', ' @test', 'Clone', 'clone'])]
    #[TestWith(['php_unit_method_casing', ' @test', 'ShallowClone', 'shallowClone'])]
    #[TestWith(['php_unit_test_annotation', ' @test', 'one', 'testOne'])]
    #[TestWith(['php_unit_test_annotation', ' @test', 'clone', 'testClone'])]
    #[TestWith(['php_unit_test_annotation', ' @test', 'shallowClone', 'testShallowClone'])]
    public function testOnlyTheDependencyMethodNameFollowsTheRename(string $rule, string $tag, string $original, string $renamed): void
    {
        $file = static fn (string $annotation, string $name): string => <<<PHP
            <?php
            class FooTest extends TestCase {
                /**$annotation */
                public function $name() {}
                /**
                 * A reference to @depends $original in prose.
                 * @testWith ["@depends $original in text"]
                 * @dataProvider rows_for_case
                 * @depends $name\t
                 * @depends !clone\tFooTest::$name note_with_underscores
                 * @depends Other::$original
                 */
                public static function testConsumer() {}
                /** @depends $name */
                public function testInstance() {}
            }
            PHP;
        $safety = 'php_unit_method_casing' === $rule ? [] : ['--potentially-unsafe'];
        $fixed = (new MagoWorkspace())->fix([$file($tag, $original)], '8.3', ['symfony/'.$rule], $safety);

        self::assertSame([$file('php_unit_method_casing' === $rule ? $tag : '', $renamed)], $fixed);
    }

    public function testKeepsTheCloneOptionOfADependency(): void
    {
        $file = static fn (string $name): string => "<?php\n\nclass FooTest extends TestCase\n{\n    /** @test */\n    public function $name(): void\n    {\n    }\n\n    /**\n     * @depends clone $name\n     * @depends !clone $name\n     * @depends shallowClone $name\n     * @depends !shallowClone $name\n     */\n    public function testLogsOut(): void\n    {\n    }\n}\n";
        $mago = new MagoWorkspace();

        foreach (['UserLogsIn', '_user_logs_in'] as $name) {
            self::assertSame($file('userLogsIn'), $mago->fix(['FooTest' => $file($name)], '8.3', ['symfony/php_unit_method_casing'])['FooTest']);
        }
    }

    /** A method a pragma holds keeps its name and every tag that names it; the others are still fixed. */
    #[DataProvider('suppressed')]
    public function testHoldsOnlyWhatAPragmaNames(string $rule, string $expected, string $input): void
    {
        $safety = 'php_unit_method_casing' === $rule ? [] : ['--potentially-unsafe'];

        self::assertSame($expected, (new MagoWorkspace())->fix(['FooTest' => $input], '8.3', ["symfony/$rule"], $safety)['FooTest']);
    }

    /** @return iterable<string, array{string, string, string}> the rule, the expected code and the code */
    public static function suppressed(): iterable
    {
        $file = static fn (string ...$methods): string => "<?php\n\nclass FooTest extends TestCase\n{\n".implode("\n", $methods)."}\n";
        $method = static fn (string $name, string $before = ''): string => "$before    public function $name(): void\n    {\n    }\n";

        $rule = 'php_unit_method_casing';
        $held = "    // @mago-ignore lint:symfony/$rule\n";
        $on = static fn (string $name): string => "    /** @depends $name */\n";
        $both = static fn (string $first, string $second): string => "    /**\n     * @depends $first\n     * @depends $second\n     */\n";

        yield 'casing, on the method depended on' => [
            $rule,
            $file($method('test_one', $held), $method('testTwo', $on('test_one'))),
            $file($method('test_one', $held), $method('test_two', $on('test_one'))),
        ];
        yield 'casing, on the dependent method' => [
            $rule,
            $file($method('testOne'), $method('test_two', $on('testOne').$held)),
            $file($method('test_one'), $method('test_two', $on('test_one').$held)),
        ];
        yield 'casing, above the docblock of a method with another one after it' => [
            $rule,
            $file($method('test_one', $held."    /** @test */\n"), $method('testTwo')),
            $file($method('test_one', $held."    /** @test */\n"), $method('test_two')),
        ];
        yield 'casing, above the docblock of a method with another class after it' => [
            $rule,
            $file($method('test_one', $held."    /** @test */\n"))."\nclass BarTest extends TestCase\n{\n".$method('testTwo')."}\n",
            $file($method('test_one', $held."    /** @test */\n"))."\nclass BarTest extends TestCase\n{\n".$method('test_two')."}\n",
        ];
        yield 'casing, on one of two methods a docblock names' => [
            $rule,
            $file($method('test_a', $held), $method('testB'), $method('testAll', $both('test_a', 'testB'))),
            $file($method('test_a', $held), $method('test_b'), $method('test_all', $both('test_a', 'test_b'))),
        ];

        $rule = 'php_unit_test_annotation';
        $held = "    // @mago-ignore lint:symfony/$rule\n";
        $tag = "    /** @test */\n";
        $stripped = "    /** */\n";
        $tagged = static fn (string $name): string => "    /**\n     * @test\n     * @depends $name\n     */\n";

        yield 'prefix, on the method depended on' => [
            $rule,
            $file($method('one', $tag.$held), $method('testTwo', "    /**\n     *\n     * @depends one\n     */\n")),
            $file($method('one', $tag.$held), $method('two', $tagged('one'))),
        ];
        yield 'prefix, on the dependent method' => [
            $rule,
            $file($method('testOne', $stripped), $method('two', $tagged('testOne').$held)),
            $file($method('one', $tag), $method('two', $tagged('one').$held)),
        ];
        yield 'prefix, above the docblock of a method with another one after it' => [
            $rule,
            $file($method('one', $held.$tag), $method('testTwo', $stripped)),
            $file($method('one', $held.$tag), $method('two', $tag)),
        ];
        yield 'prefix, above the docblock of a method with another class after it' => [
            $rule,
            $file($method('one', $held.$tag))."\nclass BarTest extends TestCase\n{\n".$method('testTwo', $stripped)."}\n",
            $file($method('one', $held.$tag))."\nclass BarTest extends TestCase\n{\n".$method('two', $tag)."}\n",
        ];
        yield 'prefix, on one of two methods a docblock names' => [
            $rule,
            $file($method('a', $tag.$held), $method('testB', $stripped), $method('testAll', $both('a', 'testB'))),
            $file($method('a', $tag.$held), $method('b', $tag), $method('testAll', $both('a', 'b'))),
        ];
    }

    /** @return iterable<string, array{string}> */
    public static function untouched(): iterable
    {
        $file = static fn (string $body): array => ["<?php\n\nclass FooTest extends TestCase\n{\n$body}\n"];

        yield 'a method named in an attribute' => $file("    public function test_foo(): void\n    {\n    }\n\n    #[Depends('test_foo')]\n    public function testBar(): void\n    {\n    }\n");
        yield 'a method the class calls' => $file("    /** @test */\n    public function foo(): void\n    {\n    }\n\n    public function testBar(): void\n    {\n        \$this->foo();\n    }\n");
        yield 'a call on self' => $file("    /** @test */\n    public function foo(): void\n    {\n    }\n\n    public function testBar(): void\n    {\n        self::foo();\n    }\n");
        yield 'a call on static' => $file("    /** @test */\n    public function foo(): void\n    {\n    }\n\n    public function testBar(): void\n    {\n        static::foo();\n    }\n");
        yield 'a call on parent' => $file("    /** @test */\n    public function foo(): void\n    {\n    }\n\n    public function testBar(): void\n    {\n        parent::foo();\n    }\n");
        yield 'a call on the class by name' => $file("    /** @test */\n    public function foo(): void\n    {\n    }\n\n    public function testBar(): void\n    {\n        FooTest::foo();\n    }\n");
        yield 'a first-class callable' => $file("    /** @test */\n    public function foo(): void\n    {\n    }\n\n    public function testBar(): void\n    {\n        \$this->foo(...);\n    }\n");
        yield 'a callable on $this' => $file("    /** @test */\n    public function foo(): void\n    {\n    }\n\n    public function testBar(): void\n    {\n        array_map([\$this, 'foo'], []);\n    }\n");
        yield 'a callable on self' => $file("    /** @test */\n    public function foo(): void\n    {\n    }\n\n    public function testBar(): void\n    {\n        array_map([self::class, 'foo'], []);\n    }\n");
        yield 'a callable on static' => $file("    /** @test */\n    public function foo(): void\n    {\n    }\n\n    public function testBar(): void\n    {\n        array_map(array(static::class, 'foo'), []);\n    }\n");
        yield 'a callable in a string' => $file("    /** @test */\n    public function foo(): void\n    {\n    }\n\n    public function testBar(): void\n    {\n        array_map('self::foo', []);\n    }\n");
        yield 'a case-only rename of a method named in an attribute' => $file("    #[\\PHPUnit\\Framework\\Attributes\\Test]\n    public function UserLogsIn(): void\n    {\n    }\n\n    #[Depends('UserLogsIn')]\n    public function testUserLogsOut(): void\n    {\n    }\n");
        yield 'an email address that looks like the tag' => $file("    /** Logs in as admin@test.com. */\n    public function helper(): void\n    {\n    }\n");
        yield 'a data provider named in a docblock' => $file("    /** @dataProvider test_cases */\n    public function testIt(\$a): void\n    {\n    }\n\n    public static function test_cases(): array\n    {\n    }\n");
        yield 'a data provider named after the class' => $file("    /** @dataProvider FooTest::test_cases */\n    public function testIt(\$a): void\n    {\n    }\n\n    public static function test_cases(): array\n    {\n    }\n");
        yield 'a case-only rename of a data provider' => $file("    #[\\PHPUnit\\Framework\\Attributes\\Test]\n    public function UserLogsIn(): void\n    {\n    }\n\n    /** @dataProvider UserLogsIn */\n    public function testIt(\$a): void\n    {\n    }\n");
        yield 'a tagged data provider' => $file("    /** @test */\n    public function cases(): array\n    {\n    }\n\n    /** @dataProvider cases */\n    public function testIt(\$a): void\n    {\n    }\n");
        yield 'a kept dependency with a note after a tab' => $file("    public function test_foo(): void\n    {\n    }\n\n    /** @depends test_foo\tfirst */\n    public function testBar(): void\n    {\n        \$this->test_foo();\n    }\n");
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
