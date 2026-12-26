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

    /** The `}` of `"$x}"` is a part of the string, not the end of the namespace. */
    public function testReadsABracketInAStringAsText(): void
    {
        $this->assertAccepts("<?php\nnamespace N {\n    use A\\B;\n    \$s = \"\$x}\";\n    new B();\n}\n");
    }

    public function testKeepsTheTypesOfAnIntersectionProperty(): void
    {
        $this->assertAccepts("<?php\nuse A\\Foo;\nuse A\\Bar;\nclass B { public Foo&Bar \$x; }\n");
    }

    /** `static` also starts a typed property; here it does not. */
    #[DataProvider('usedConstants')]
    public function testKeepsAConstantUsedAfterStatic(string $code): void
    {
        $this->assertAccepts($code);
    }

    /** PHP 8.4's `private(set)` starts a typed property too. */
    #[RequiresPhp('>= 8.4')]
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
