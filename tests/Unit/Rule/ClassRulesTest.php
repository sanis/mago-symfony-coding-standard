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
        $mago = new MagoWorkspace();

        self::assertSame($code, $mago->fix(['Case' => $code], '8.1', ['symfony/'.$rule], safety: [])['Case']);
        self::assertGreaterThan(0, $mago->report(['Case' => $code], '8.1', ['symfony/'.$rule])['Case']);
    }

    /** @return iterable<string, array{string, string}> code PHP-CS-Fixer would break or change in meaning */
    public static function leftAlone(): iterable
    {
        yield 'wakeup with a parameter' => ['modern_serialization_methods', '<?php class A { function __wakeup($a) {} }'];
        yield 'new name in another case' => ['modern_serialization_methods', '<?php class A { function __sleep() {} function __Serialize() {} }'];
        yield 'final members' => ['protected_to_private', '<?php final class A { final protected $a; final protected function f() {} }'];
        yield 'code behind a comment' => ['ordered_class_elements', "<?php class A {\n    public \$a; // c\n    use T; public \$b;\n}"];
        yield 'attributes' => ['single_class_element_per_statement', '<?php class A { #[B] public $a, $b; }'];
        yield 'parent call without a parent' => ['no_php4_constructor', '<?php class A { function A() { $this->__construct(); } }'];
        yield 'more than the one call' => ['no_php4_constructor', '<?php class A { function A($a) { if ($a) { $this->__construct($a); } } function __construct($a) {} }'];
        yield 'own method named like the parent' => ['no_php4_constructor', '<?php class A extends B { function f() { $this->B(); } function B() {} }'];
        yield 'constant named like the class' => ['self_accessor', '<?php class A { const A = 1; function f($x = [A]) {} }'];
        yield 'function inside a method' => ['self_accessor', '<?php class A { function f() { function g() { return new A(); } } }'];
    }

    #[DataProvider('leftAlone')]
    public function testLeavesAlone(string $rule, string $code): void
    {
        $mago = new MagoWorkspace();

        self::assertSame(0, $mago->report(['Case' => $code], '8.1', ['symfony/'.$rule])['Case']);
    }
}
