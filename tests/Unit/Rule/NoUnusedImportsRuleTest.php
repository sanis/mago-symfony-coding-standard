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

    public function testDoesNotReadAShortNameInsideAnAccentedWordOfAComment(): void
    {
        $file = "<?php\nnamespace N;\n\n%s// Le paiement est reçu.\n";

        $this->assertFixes(sprintf($file, "\n"), sprintf($file, "use function Symfony\\Component\\String\\u;\n\n"));
    }

    public function testIgnoresTheCaseOfAnAccentedShortNameInAComment(): void
    {
        $this->assertAccepts("<?php\nnamespace N;\n\nuse App\\Entity\\Élan;\n\n// Un élan.\n");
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

    /** PHP-CS-Fixer takes such an import out twice, and the comment then takes what follows. */
    #[DataProvider('commentsBeforeAnImportOfTheOwnNamespace')]
    public function testRemovesAnImportWithoutCommentingOutTheNext(string $expected, string $input): void
    {
        $this->assertFixes($expected, $input);
    }

    /** @return iterable<string, array{string, string}> the expected code and the code to fix */
    public static function commentsBeforeAnImportOfTheOwnNamespace(): iterable
    {
        $entity = "<?php\nnamespace App\\Entity;\n\n// Entities\n%suse Doctrine\\ORM\\Mapping as ORM;\n\n#[ORM\\Entity]\nclass Post {}\n";
        yield 'a comment on its own line' => [sprintf($entity, ''), sprintf($entity, "use App\\Entity\\User;\n")];

        $trailing = "<?php\nnamespace N;\n\nuse Y\\A; // a\n%suse Y\\C;\n\nnew A(new C());\n";
        yield 'a trailing comment on the import before' => [sprintf($trailing, ''), sprintf($trailing, "use N\\B;\n")];
    }

    #[DataProvider('importsNextToSuchAnImport')]
    public function testRemovesTheOtherImportsNextToSuchAnImport(string $comment, string $next): void
    {
        $file = "<?php\nnamespace N;\n\n$comment c\n%suse Y\\C;\n\nnew C();\n";

        $this->assertFixes(sprintf($file, ''), sprintf($file, "use N\\B;\n$next\n"));
    }

    /** @return iterable<string, array{string, string}> the comment's sign and the import after the first one */
    public static function importsNextToSuchAnImport(): iterable
    {
        yield 'one of another namespace' => ['//', 'use Y\\Unused;'];
        yield 'one of the own namespace' => ['#', 'use function N\\f;'];
    }

    #[DataProvider('importsFollowedByAComment')]
    public function testRemovesAnImportOfTheOwnNamespaceFollowedByAComment(string $input): void
    {
        $this->assertFixes("<?php\nnamespace N;\n\n// c\n// d\nuse Y\\C;\n\nnew C();\n", $input);
    }

    /** @return iterable<string, array{string}> */
    public static function importsFollowedByAComment(): iterable
    {
        yield 'on its line' => ["<?php\nnamespace N;\n\n// c\nuse N\\B; // d\nuse Y\\C;\n\nnew C();\n"];
        yield 'on the next' => ["<?php\nnamespace N;\n\n// c\nuse N\\B;\n// d\nuse Y\\C;\n\nnew C();\n"];
    }

    #[DataProvider('blockCommentsLeftOnTheLine')]
    public function testKeepsWhatFollowsABlockCommentThatARemovalLeaves(string $expected, string $input): void
    {
        $this->assertFixes("<?php\nnamespace N;\n\n$expected", "<?php\nnamespace N;\n\n$input");
    }

    /** @return iterable<string, array{string, string}> the expected code and the code to fix */
    public static function blockCommentsLeftOnTheLine(): iterable
    {
        $expected = "// c/* x */\nuse Y\\C;\n\nnew C();\n";
        yield 'from a group' => [$expected, "// c\nuse Y\\{U, /* x */ V};\nuse N\\B;\nuse Y\\C;\n\nnew C();\n"];
        yield 'from before a `;`' => [$expected, "// c\nuse Y\\U /* x */;\nuse N\\B;\nuse Y\\C;\n\nnew C();\n"];
        yield 'from an import of the own namespace' => [
            "// c/* m */\nuse Y\\C;\n\nnew C();\n",
            "// c\nuse /* m */ N\\B;\n\nuse N\\E;\nuse Y\\C;\n\nnew C();\n",
        ];
        yield 'before a docblock' => [
            "// c/* x */\n/** doc */\nfunction f() {}\n",
            "// c\nuse Y\\U /* x */;\nuse N\\B;\n/** doc */\nfunction f() {}\n",
        ];
    }

    #[DataProvider('unusedImportsOfTheOwnNamespaceInAStatement')]
    public function testRemovesAnUnusedImportOfTheOwnNamespaceOnce(string $expected, string $input): void
    {
        $file = "<?php\nnamespace App;\n\n%s\n\nnew C(new D());\n";

        $this->assertFixes(sprintf($file, $expected), sprintf($file, $input));
    }

    /** @return iterable<string, array{string, string}> the expected statement and the statement */
    public static function unusedImportsOfTheOwnNamespaceInAStatement(): iterable
    {
        yield 'in a list' => ['use App\\Sub\\C,Lib\\D;', 'use App\\Sub\\C,App\\Unused,Lib\\D;'];
        yield 'in a group' => ['use App\\{Sub\\C,Sub\\D};', 'use App\\{Sub\\C,Unused,Sub\\D};'];
        yield 'in a list with spaces' => ['use App\\Sub\\C, Lib\\D;', 'use App\\Sub\\C, App\\Unused, Lib\\D;'];
    }

    public function testRemovesAnImportWhoseCommentKeepsItsLineBreak(): void
    {
        $this->assertFixes(
            "<?php\nnamespace N;\n\n// c\n\$x = 1;\n",
            "<?php\nnamespace N;\n\n// c\nuse N\\B;\n\n\$x = 1;\n",
        );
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

    #[DataProvider('membersCalledNamespace')]
    public function testKeepsImportsUsedAfterAMemberCalledNamespace(string $members): void
    {
        $this->assertAccepts(
            "<?php\nnamespace App;\n\nuse Lib\\Foo;\nuse Lib\\Bar;\n\nclass A\n{\n    $members\n\n    public function f() { return new Foo(new Bar()); }\n}\n\nclass Z { public public function a() {} }\n",
        );
    }

    /** @return iterable<string, array{string}> */
    public static function membersCalledNamespace(): iterable
    {
        yield 'a constant' => ["const NAMESPACE = 'urn:x';"];
        yield 'a fetch of one' => ['public function g() { return self::NAMESPACE; }'];
        yield 'an enum case' => ['case NAMESPACE;'];
        yield 'a method' => ['public function namespace() {}'];
        yield 'a named argument' => ["public function g() { return h(namespace: 'urn:x'); }"];
        yield 'a trait adaptation' => ['use T { a as b; namespace as c; }'];
        yield 'a typed constant' => ["const string NAMESPACE = 'urn:x';"];
        yield 'a trait alias' => ['use T { a as namespace; }'];
        yield 'a fetch of one before a name' => ['public function g() { return self::NAMESPACE foo(); }'];
        yield 'an unfinished constant' => ['const NAMESPACE'];
        yield 'an unfinished enum case' => ['case NAMESPACE'];
    }

    /** @return iterable<string, array{string}> */
    public static function usedConstants(): iterable
    {
        yield 'bit operation in a new static' => ["<?php\nuse const A\\FOO;\nclass B { function f(\$x) { return new static(FOO | \$x); } }\n"];
        yield 'bit operation after static::' => ["<?php\nuse const A\\FOO;\nclass B { function f(\$x) { return static::g(FOO & \$x); } }\n"];
    }
}
