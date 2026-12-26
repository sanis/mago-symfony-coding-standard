<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

final class NoUnusedImportsRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'no_unused_imports';
    }

    /** PHP-CS-Fixer takes `function b` for a class here, and removes it. */
    public function testKeepsAUsedFunctionOfAGroup(): void
    {
        $this->assertAccepts("<?php\nuse A\\{ function b, C };\nb(new C());\n");
    }

    /** PHP-CS-Fixer removes the closing tag, and the comment takes what follows. */
    #[DataProvider('importsWhoseCommentWouldHideCode')]
    public function testLeavesImportsWhoseCommentWouldHideCode(string $code): void
    {
        $this->assertAccepts($code);
    }

    /** @return iterable<string, array{string}> */
    public static function importsWhoseCommentWouldHideCode(): iterable
    {
        yield 'a group' => ["<?php use A\\{B} // c ?>\n<?php echo 1;\n"];
        yield 'a list' => ["<?php use A\\B, A\\C // c ?>\n<?php echo 1;\n"];
        yield 'before inline HTML' => ["<?php use A\\{B} # c ?>\n<p></p>\n"];
        yield 'before another import' => ["<?php use A\\{B} // c ?>\n<?php use A\\C;\nnew C();\n"];
    }

    /** The `}` of `"$x}"` is a part of the string, not the end of the namespace. */
    public function testReadsABracketInAStringAsText(): void
    {
        $this->assertAccepts("<?php\nnamespace N {\n    use A\\B;\n    \$s = \"\$x}\";\n    new B();\n}\n");
    }

    public function testKeepsTheTypesOfAnIntersectionProperty(): void
    {
        $this->assertAccepts("<?php\nuse A\\Foo;\nuse A\\Bar;\nclass B { public Foo&Bar \$x; }\n");
    }

    #[RequiresPhp('>= 8.4.0')]
    #[DataProvider('propertyHooks')]
    public function testKeepsAnImportUsedByAPropertyHook(string $code): void
    {
        $this->assertAccepts($code);
    }

    /** @return iterable<string, array{string}> */
    public static function propertyHooks(): iterable
    {
        $types = [
            'a union' => 'set(X|Y $v)',
            'an intersection' => 'set(X&Y $v)',
            'a union of an intersection' => 'set((X&Y)|null $v)',
            'a final hook' => 'final set(X|Y $v)',
            'a trailing comma' => 'set(X|Y $v,)',
        ];
        foreach ($types as $case => $hook) {
            yield $case => ["<?php\nuse A\\X;\nuse A\\Y;\nclass B { public \$p { $hook { } } }\n"];
        }

        yield 'a constant as the default' => ["<?php\nuse const A\\X;\nclass B { public int \$p = X { get => 1; } }\n"];
        yield 'a constant as the default of a promoted one' => [
            "<?php\nuse const A\\X;\nclass B { public function __construct(public int \$p = X { get => 1; }) {} }\n",
        ];
    }

    /** PHP-CS-Fixer removes these imports. */
    #[DataProvider('byReferenceParameters')]
    public function testKeepsTheTypeOfAByReferenceParameter(string $function): void
    {
        $this->assertAccepts("<?php\nuse A\\X;\n$function\n");
    }

    /** @return iterable<string, array{string}> */
    public static function byReferenceParameters(): iterable
    {
        yield 'variadic' => ['function f(X &...$a) {}'];
        yield 'of an arrow function' => ['$f = fn(X &$a) => 1;'];
    }

    public function testKeepsAConstantInABitOperationOfAnArrowFunction(): void
    {
        $this->assertAccepts("<?php\nuse const A\\X;\n\$f = fn(\$a) => X & \$a;\n");
    }

    /** `static` also starts a typed property; here it does not. */
    #[DataProvider('usedConstants')]
    public function testKeepsAConstantUsedAfterStatic(string $code): void
    {
        $this->assertAccepts($code);
    }

    /** PHP 8.4's `private(set)` starts a typed property too. */
    #[RequiresPhp('>= 8.4.0')]
    #[DataProvider('asymmetricProperties')]
    public function testKeepsTheTypesOfAnAsymmetricProperty(string $member): void
    {
        $this->assertAccepts("<?php\nuse A\\Foo;\nuse A\\Bar;\nclass B { $member }\n");
    }

    /** @return iterable<string, array{string}> */
    public static function asymmetricProperties(): iterable
    {
        yield 'a union' => ['public private(set) Foo|Bar $x;'];
        yield 'an intersection' => ['protected(set) Foo&Bar $x;'];
        yield 'a promoted one' => ['public function __construct(public private(set) Foo|Bar $x) {}'];
    }

    /** @return iterable<string, array{string}> */
    public static function usedConstants(): iterable
    {
        yield 'bit operation in a new static' => ["<?php\nuse const A\\FOO;\nclass B { function f(\$x) { return new static(FOO | \$x); } }\n"];
        yield 'bit operation after static::' => ["<?php\nuse const A\\FOO;\nclass B { function f(\$x) { return static::g(FOO & \$x); } }\n"];
    }
}
