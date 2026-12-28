<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/** What the harness does not check about the class rules. */
final class ClassRulesTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function risky(): iterable
    {
        yield 'modern_serialization_methods' => ['modern_serialization_methods', '<?php class A { function __sleep() {} }'];
        yield 'no_php4_constructor' => ['no_php4_constructor', '<?php class A { function A() {} }'];
        yield 'no_unneeded_final_method' => ['no_unneeded_final_method', '<?php final class A { final function f() {} }'];
        yield 'ordered_traits' => ['ordered_traits', '<?php class A { use C; use B; }'];
        yield 'self_accessor' => ['self_accessor', '<?php class A { function f() { return new A(); } }'];
    }

    #[DataProvider('risky')]
    public function testAPlainFixLeavesRiskyChangesAlone(string $rule, string $code): void
    {
        $batch = RuleBatch::of(__METHOD__, static fn (): iterable => self::risky());

        self::assertSame($code, $batch->fixed($rule, $code, safety: []));
        self::assertGreaterThan(0, $batch->reported($rule, $code));
    }

    /** @return iterable<string, array{string, string}> code PHP-CS-Fixer would break or change in meaning */
    public static function leftAlone(): iterable
    {
        yield 'wakeup with a parameter' => ['modern_serialization_methods', '<?php class A { function __wakeup($a) {} }'];
        yield 'new name in another case' => ['modern_serialization_methods', '<?php class A { function __sleep() {} function __Serialize() {} }'];
        yield 'value that starts with null' => ['no_null_property_initialization', '<?php class A { public $a = null ?? 1; }'];
        yield 'constant of an enum with a trait' => ['protected_to_private', '<?php enum E { use T; protected const X = 1; }'];
        yield 'calls in a nested class' => ['no_php4_constructor', '<?php class A extends B { function f() { return new class { function g() { $this->B(); parent::B(); } }; } }'];
        yield 'final members' => ['protected_to_private', '<?php final class A { final protected $a; final protected function f() {} }'];
        yield 'code behind a comment' => ['ordered_class_elements', "<?php class A {\n    public \$a; // c\n    use T; public \$b;\n}"];
        yield 'attribute behind a comment' => ['ordered_class_elements', "<?php class A { #[B] public \$a;\n use T; // c\n}"];
        yield 'return type on the old constructor' => ['no_php4_constructor', '<?php class A { function A(): void {} }'];
        yield 'return type behind a wrapping constructor' => ['no_php4_constructor', '<?php class A { function __construct($a) { $this->A($a); } function A($a): void {} }'];
        yield 'promoted parameter of a wrapping constructor' => ['no_php4_constructor', '<?php class A { function __construct(private $a) { $this->A($a); } function A($a) {} }'];
        yield 'default of a wrapping constructor' => ['no_php4_constructor', '<?php class A { function __construct($a = 1) { $this->A($a); } function A($a) {} }'];
        yield 'parameter order of a wrapping constructor' => ['no_php4_constructor', '<?php class A { function __construct($b, $a) { $this->A($a, $b); } function A($a, $b) {} }'];
        yield 'variadic wrapping constructor' => ['no_php4_constructor', '<?php class A { function __construct(...$a) { $this->A($a); } function A($a) {} }'];
        yield 'variadic on both sides' => ['no_php4_constructor', '<?php class A { function __construct(...$a) { $this->A($a); } function A(...$a) {} }'];
        yield 'calls of a parent that keeps its old name' => ['no_php4_constructor', '<?php class A extends B { function f() { $this->B(); parent::B(); } } class B { function B(): void {} }'];
        yield 'doc comment in front of code' => ['ordered_class_elements', "<?php class A { /** e */ public \$a;\n use T; // f\n}"];
        yield 'attributes' => ['single_class_element_per_statement', '<?php class A { #[B] public $a, $b; }'];
        yield 'parent call without a parent' => ['no_php4_constructor', '<?php class A { function A() { $this->__construct(); } }'];
        yield 'more than the one call' => ['no_php4_constructor', '<?php class A { function A($a) { if ($a) { $this->__construct($a); } } function __construct($a) {} }'];
        yield 'own method named like the parent' => ['no_php4_constructor', '<?php class A extends B { function f() { $this->B(); } function B() {} }'];
        yield 'constant named like the class' => ['self_accessor', '<?php class A { const A = 1; function f($x = [A]) {} }'];
        yield 'constants in a default' => ['self_accessor', '<?php class Flags { function f(int $o = A | FLAGS | B) {} }'];
        yield 'constant in a promoted default' => ['self_accessor', '<?php class Flags { function __construct(public int $o = A | FLAGS | B) {} }'];
        yield 'constant behind the colon of a ternary' => ['self_accessor', '<?php class Flags { function f($o = X ? Y : FLAGS | B) {} }'];
        yield 'constant inside a ternary' => ['self_accessor', '<?php class Flags { function f($o = X ? FLAGS | B : 1) {} }'];
        yield 'constant behind a short ternary' => ['self_accessor', '<?php class Flags { function f($a = A ?: FLAGS | B) {} }'];
        yield 'constant in an attribute argument' => ['self_accessor', '<?php class Flags { function f(#[Attr(A | FLAGS | B)] $a) {} }'];
        yield 'constant in parentheses' => ['self_accessor', '<?php class Flags { function f($o = (FLAGS | B)) {} }'];
        yield 'constant in an array' => ['self_accessor', '<?php class Flags { function f($o = [1, FLAGS | B]) {} }'];
        yield 'name behind ::' => ['self_accessor', '<?php class Draft { const X = Status::Draft::Y; function f() { return [Status::Draft::X, Status::Draft::class]; } }'];
        yield 'attributes on a wrapping constructor' => ['no_php4_constructor', '<?php class A { #[B] public function __construct($a) { $this->A($a); } function A($a) {} }'];
        yield 'function inside a method' => ['self_accessor', '<?php class A { function f() { function g() { return new A(); } } }'];
    }

    public function testWordsThatACommentSeparatedStayApart(): void
    {
        $fixed = (new MagoWorkspace())->fix(['Case' => '<?php class A { static/**/int $a, $b; const/**/C = 1, D = 2; }'], '8.1', ['symfony/single_class_element_per_statement']);

        self::assertSame('<?php class A { static/**/int $a; static int $b; const/**/C = 1; const D = 2; }', $fixed['Case']);
    }

    public function testAClassKeepsThePrefixItsDirectoriesGive(): void
    {
        $mago = new MagoWorkspace();
        $sources = [
            'Basic/Foo' => '<?php class BASIC_FOO {}',
            'Basic/Bar' => '<?php namespace Basic; class BASIC_BAR {}',
        ];

        self::assertSame(
            ['Basic/Foo' => '<?php class Basic_Foo {}', 'Basic/Bar' => '<?php namespace Basic; class Bar {}'],
            $mago->fix($sources, '8.1', ['symfony/psr_autoloading']),
        );
        self::assertSame($sources, $mago->fix($sources, '8.1', ['symfony/psr_autoloading'], safety: []));
    }

    /** @return iterable<string, array{string, string}> file name and code */
    public static function namesLeft(): iterable
    {
        yield 'reserved' => ['Int', '<?php class Number {}'];
        yield 'imported' => ['Foo', '<?php use Other\\Foo; class Bar extends Foo {}'];
        yield 'class of PHP' => ['DateTime', '<?php class Clock {}'];
        yield 'own parent' => ['Foo', '<?php namespace App; class Bar extends Foo {}'];
        yield 'own parent, fully qualified' => ['Foo', '<?php class Bar extends \\Foo {}'];
        yield 'own interface' => ['Foo', '<?php namespace App; interface Bar extends Baz, Foo {}'];
        yield 'own trait' => ['Foo', '<?php namespace App; class Bar { use Foo; }'];
    }

    #[DataProvider('namesLeft')]
    public function testAClassIsNotNamedSoThatItDoesNotCompile(string $file, string $code): void
    {
        self::assertSame(0, (new MagoWorkspace())->report([$file => $code], '8.1', ['symfony/psr_autoloading'])[$file]);
    }

    /** @return iterable<string, array{string, string, string}> file name, code and fixed code */
    public static function namesTaken(): iterable
    {
        yield 'only a function has the name' => ['Dump', '<?php use function Lib\\dump; class Dumper {}', '<?php use function Lib\\dump; class Dump {}'];
        yield 'class of PHP in another namespace' => ['DateTime', '<?php namespace App; class Clock {}', '<?php namespace App; class DateTime {}'];
        yield 'parent of another namespace' => ['Foo', '<?php namespace App; class Bar extends \\Foo {}', '<?php namespace App; class Foo extends \\Foo {}'];
    }

    #[DataProvider('namesTaken')]
    public function testAClassIsNamedAfterItsFile(string $file, string $code, string $expected): void
    {
        self::assertSame($expected, (new MagoWorkspace())->fix([$file => $code], '8.1', ['symfony/psr_autoloading'])[$file]);
    }

    public function testAClassDeclaredInAFunctionUsesSelf(): void
    {
        $fixed = (new MagoWorkspace())->fix(['Case' => '<?php function load() { class A { function f() { return new A(); } } }'], '8.1', ['symfony/self_accessor']);

        self::assertSame('<?php function load() { class A { function f() { return new self(); } } }', $fixed['Case']);
    }

    /** @return iterable<string, array{string, string, string}> rule, parameter, and what PHP-CS-Fixer writes for it */
    public static function setOnlyParameters(): iterable
    {
        yield 'public(set)' => ['modifier_keywords', 'public(set)', 'public public(set)'];
        yield 'protected(set)' => ['modifier_keywords', 'protected(set)', 'public protected(set)'];
        yield 'private(set)' => ['modifier_keywords', 'private(set)', 'public private(set)'];
        yield 'protected(set) in a final class' => ['protected_to_private', 'protected(set)', 'private(set)'];
    }

    #[DataProvider('setOnlyParameters')]
    public function testTakesASetOnlyParameterForPromoted(string $rule, string $written, string $expected): void
    {
        $code = static fn (string $modifiers): string => "<?php final class A { public function __construct($modifiers int \$a) {} }";
        $fixed = (new MagoWorkspace())->fix(['Case' => $code($written)], '8.4', ["symfony/$rule"]);

        self::assertSame($code($expected), $fixed['Case']);
    }

    public function testAReadonlyParameterWithASetVisibilityIsStillPromoted(): void
    {
        $fixed = (new MagoWorkspace())->fix(['Case' => '<?php class A { public function __construct(readonly private(set) int $a) {} }'], '8.4', ['symfony/modifier_keywords']);

        self::assertSame('<?php class A { public function __construct(public private(set) readonly int $a) {} }', $fixed['Case']);
    }

    /** @return iterable<string, array{string}> trait imports PHP-CS-Fixer finds in order */
    public static function traitsInOrder(): iterable
    {
        yield 'backslashes in the first statement' => ['<?php class A { use \X, \Y; use X\Z; }'];
        yield 'backslash on a later name' => ['<?php class A { use A, \B; use AA; }'];
        yield 'relative name' => ['<?php class A { use namespace\B; use C; }'];
        yield 'relative name in a list' => ['<?php class A { use namespace\B, C; }'];
    }

    #[DataProvider('traitsInOrder')]
    public function testLeavesTraitImportsInOrder(string $code): void
    {
        $batch = RuleBatch::of(__METHOD__, static function (): iterable {
            foreach (self::traitsInOrder() as [$inOrder]) {
                yield ['ordered_traits', $inOrder];
            }
        });

        self::assertSame(0, $batch->reported('ordered_traits', $code));
    }

    public function testTraitImportsSortByTheNamesAsWritten(): void
    {
        $fixed = (new MagoWorkspace())->fix(['Case' => '<?php class A { use X\Z; use \X, \Y; }'], '8.1', ['symfony/ordered_traits']);

        self::assertSame('<?php class A { use \X, \Y; use X\Z; }', $fixed['Case']);
    }

    /** @return iterable<string, array{string, string}> code and PHP-CS-Fixer's result */
    public static function commentedCalls(): iterable
    {
        yield 'a call of the old constructor of the parent' => [
            "<?php class A extends B { function f() { \$this // the old constructor\n ->B(1); } }",
            "<?php class A extends B { function f() { parent // the old constructor\n ::__construct(1); } }",
        ];
        yield 'a call in the renamed constructor' => [
            '<?php class A extends B { function A() { $this /* note */ ->__construct(); } }',
            '<?php class A extends B { function __construct() { parent /* note */ ::__construct(); } }',
        ];
    }

    #[DataProvider('commentedCalls')]
    public function testKeepsACommentInsideARewrittenCall(string $code, string $expected): void
    {
        $batch = RuleBatch::of(__METHOD__, static function (): iterable {
            foreach (self::commentedCalls() as [$commented]) {
                yield ['no_php4_constructor', $commented];
            }
        });

        self::assertSame($expected, $batch->fixed('no_php4_constructor', $code));
    }

    /** @return iterable<string, array{string, string, string}> rule, code and what PHP-CS-Fixer makes of it */
    public static function fixedDespiteTheGuards(): iterable
    {
        yield 'a // comment behind another' => ['ordered_class_elements', "<?php class A { // e\n public \$a;\n use T; // f\n}", "<?php class A {\n use T; // f // e\n public \$a;\n}"];
        yield 'a # comment behind another' => ['ordered_class_elements', "<?php class A { # e\n public \$a;\n use T; // f\n}", "<?php class A {\n use T; // f # e\n public \$a;\n}"];
        yield 'a /* */ comment that ends its line' => ['ordered_class_elements', "<?php class A { /* e */\n public \$a;\n use T; // f\n}", "<?php class A {\n use T; // f /* e */\n public \$a;\n}"];
        yield 'parameters that differ by a comment' => ['no_php4_constructor', '<?php class A { function __construct( $a /* x */ ) { $this->A($a); } function A($a) {} }', '<?php class A { function __construct($a) {} }'];
        yield 'a parent that is renamed' => ['no_php4_constructor', '<?php class A extends B { function f() { parent::B(); } } class B { function B() {} }', '<?php class A extends B { function f() { parent::__construct(); } } class B { function __construct() {} }'];
        yield 'a removed method with a return type' => ['no_php4_constructor', '<?php class A { function A($a): void { $this->__construct($a); } function __construct($a) {} }', '<?php class A { function __construct($a) {} }'];
    }

    #[DataProvider('fixedDespiteTheGuards')]
    public function testFixesWhatStaysValid(string $rule, string $code, string $expected): void
    {
        self::assertSame($expected, RuleBatch::of(__METHOD__, static fn (): iterable => self::fixedDespiteTheGuards())->fixed($rule, $code));
    }

    public function testATypeNextToADefaultOrAnAttributeStillUsesSelf(): void
    {
        $code = '<?php class Flags { function f(int|Flags|null $a = A | B, Flags $b = Flags::X, #[Attr(Flags::X)] $c = [1, 2], Flags $d = null): Flags|int {} }';

        $fixed = (new MagoWorkspace())->fix(['Case' => $code], '8.1', ['symfony/self_accessor']);

        self::assertSame('<?php class Flags { function f(int|self|null $a = A | B, self $b = self::X, #[Attr(self::X)] $c = [1, 2], self $d = null): self|int {} }', $fixed['Case']);
    }

    /** @return iterable<string, array{string, string}> code and fixed code */
    public static function commentsAroundTraitImports(): iterable
    {
        yield 'behind the member in front' => [
            "<?php class A {\n    public \$a; // a\n    // z\n    use Z;\n    use B;\n}",
            "<?php class A {\n    public \$a; // a\n    use B;\n    // z\n    use Z;\n}",
        ];
        yield 'behind the brace of the class' => [
            "<?php class A { // z\n    use Z;\n    use B;\n}",
            "<?php class A { use B;\n    // z\n    use Z;\n}",
        ];
    }

    #[DataProvider('commentsAroundTraitImports')]
    public function testSortedTraitImportsLeaveTheCommentOfTheMemberInFront(string $code, string $expected): void
    {
        $batch = RuleBatch::of(__METHOD__, static function (): iterable {
            foreach (self::commentsAroundTraitImports() as [$commented]) {
                yield ['ordered_traits', $commented];
            }
        });

        self::assertSame($expected, $batch->fixed('ordered_traits', $code));
    }

    /** @return iterable<string, array{string, string}> code and what PHP-CS-Fixer makes of it with all three rules */
    public static function fixedTogether(): iterable
    {
        yield 'a comment behind a property' => [
            "<?php class A {\n    public \$a; // about a\n    use Z;\n    use B;\n    function f() {}\n}",
            "<?php class A {\n    use B;\n    use Z;\n    public \$a; // about a\n    public function f() {}\n}",
        ];
        yield 'imports with doc comments' => [
            "<?php class A {\n    public \$a; // about a\n    /** z */\n    use Z;\n    /** b */\n    use B;\n    function f() {}\n}",
            "<?php class A {\n    /** b */\n    use B;\n    /** z */\n    use Z;\n    public \$a; // about a\n    public function f() {}\n}",
        ];
    }

    #[DataProvider('fixedTogether')]
    public function testClassRulesRunTogetherKeepCommentsWithTheirMembers(string $code, string $expected): void
    {
        $rules = ['modifier_keywords', 'ordered_class_elements', 'ordered_traits'];
        $batch = RuleBatch::of(__METHOD__, static function () use ($rules): iterable {
            foreach (self::fixedTogether() as [$together]) {
                yield [$rules, $together];
            }
        });

        self::assertSame($expected, $batch->fixed($rules, $code));
    }

    /** @return iterable<string, array{string}> code with a constant, not a type, in a hook of a promoted parameter */
    public static function constantsInHooks(): iterable
    {
        yield 'get expression' => ['<?php class Flags { function __construct(public int $a { get => $this->a ? 1 : FLAGS; }) {} }'];
        yield 'set expression' => ['<?php class Flags { function __construct(public int $a { set(int $v) => $v ? 1 : FLAGS; }) {} }'];
        yield 'first argument' => ['<?php class Flags { function __construct(public int $a { get { return f(FLAGS | B); } }) {} }'];
        yield 'later argument' => ['<?php class Flags { function __construct(public int $a { get { return g(1, FLAGS | B); } }) {} }'];
        yield 'inside a ternary' => ['<?php class Flags { function __construct(public int $a { get { return $this->a ? FLAGS | B : 1; } }) {} }'];
    }

    #[DataProvider('constantsInHooks')]
    public function testLeavesAConstantInAHookAlone(string $code): void
    {
        $batch = RuleBatch::of(
            __METHOD__,
            static function (): iterable {
                foreach (self::constantsInHooks() as [$hooked]) {
                    yield ['self_accessor', $hooked];
                }
            },
            '8.4',
        );

        self::assertSame(0, $batch->reported('self_accessor', $code));
    }

    /** @return iterable<string, array{string, string}> code and fixed code */
    public static function typesAroundHooks(): iterable
    {
        yield 'set parameter and a later parameter' => [
            '<?php class Flags { function __construct(public ?Flags $a { set(?Flags $v) { $this->a = $v ?: FLAGS; } }, Flags $b) {} }',
            '<?php class Flags { function __construct(public ?self $a { set(?self $v) { $this->a = $v ?: FLAGS; } }, self $b) {} }',
        ];
        yield 'default in front of the hooks' => [
            '<?php class Flags { function __construct(public ?Flags $a = null { set(?Flags $v) => $v; }) {} }',
            '<?php class Flags { function __construct(public ?self $a = null { set(?self $v) => $v; }) {} }',
        ];
    }

    #[DataProvider('typesAroundHooks')]
    public function testTypesAroundHooksUseSelf(string $code, string $expected): void
    {
        $batch = RuleBatch::of(
            __METHOD__,
            static function (): iterable {
                foreach (self::typesAroundHooks() as [$hooked]) {
                    yield ['self_accessor', $hooked];
                }
            },
            '8.4',
        );

        self::assertSame($expected, $batch->fixed('self_accessor', $code));
    }

    /** @return iterable<string, array{string, string, string}> rule, code and fixed code */
    public static function computedNames(): iterable
    {
        yield 'after ::' => ['modifier_keywords', "<?php class C { const X = B::{'x'}; function f() {} }", "<?php class C { public const X = B::{'x'}; public function f() {} }"];
        yield 'after ->' => ['modifier_keywords', "<?php class C { const X = E::A->{'value'}; function f() {} }", "<?php class C { public const X = E::A->{'value'}; public function f() {} }"];
        yield 'after ?->' => ['modifier_keywords', "<?php class C { const X = E::A?->{'value'}; function f() {} }", "<?php class C { public const X = E::A?->{'value'}; public function f() {} }"];
        yield 'in a list' => ['single_class_element_per_statement', "<?php class A { public static \$a = B::{'x'}, \$b; }", "<?php class A { public static \$a = B::{'x'}; public static \$b; }"];
        yield 'before hooks' => ['modifier_keywords', "<?php class A { public \$a = B::{'x'} { get => 1; } function f() {} }", "<?php class A { public \$a = B::{'x'} { get => 1; } public function f() {} }"];
    }

    #[DataProvider('computedNames')]
    public function testABraceOfAComputedNameDoesNotEndTheStatement(string $rule, string $code, string $expected): void
    {
        self::assertSame($expected, RuleBatch::of(__METHOD__, static fn (): iterable => self::computedNames(), '8.4')->fixed($rule, $code));
    }

    public function testAListWithAComputedNameThatIsRightIsNotReported(): void
    {
        self::assertSame(0, (new MagoWorkspace())->report(['Case' => "<?php class A { public static \$a = B::{'x'}, \$b; }"], '8.4', ['symfony/modifier_keywords'])['Case']);
    }

    #[DataProvider('leftAlone')]
    public function testLeavesAlone(string $rule, string $code): void
    {
        self::assertSame(0, RuleBatch::of(__METHOD__, static fn (): iterable => self::leftAlone())->reported($rule, $code));
    }
}
