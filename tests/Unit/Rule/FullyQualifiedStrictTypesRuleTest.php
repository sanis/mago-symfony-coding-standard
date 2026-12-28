<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;

final class FullyQualifiedStrictTypesRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'fully_qualified_strict_types';
    }

    public function testShortensTwoNamesImportedByOneStatement(): void
    {
        $this->assertFixes(
            "<?php\nnamespace N;\nuse X\\A, X\\B;\n/** @param A|B \$a */\nfunction f(\$a) {}\n",
            "<?php\nnamespace N;\nuse X\\A, X\\B;\n/** @param \\X\\A|\\X\\B \$a */\nfunction f(\$a) {}\n",
        );
    }

    /** The pattern that finds the types gives up on this one. */
    public function testLeavesADocBlockWithADeepUnfinishedShape(): void
    {
        $shape = 'array{page: int, limit: int, filter: array{status: string, from: string, customer: array{id: int, name: string, address: array{city: string, zip: string, country: array{code: string, name: string, region: array{id: int, name: string, geo: }}}}}}';

        $this->assertAccepts(
            "<?php\nnamespace N;\nclass C\n{\n    /**\n     * Finds them.\n     *\n     * @param $shape \$query\n     *\n     * @return list<\$this>\n     */\n    public function f(\$query) {}\n}\n",
        );
    }

    /** `resource` is a class like any other to PHP. PHP-CS-Fixer shortens it. */
    public function testKeepsTheBackslashOfAGlobalClassCalledResource(): void
    {
        $this->assertAccepts("<?php\nnamespace N;\nnew \\Resource();\n");
    }

    /** PHP-CS-Fixer writes `DateTime`, which is `Y\Date` here. */
    public function testReadsEveryAliasOfAClassImportedTwice(): void
    {
        $this->assertAccepts("<?php\nuse Y\\Date as DateTime;\nuse Y\\Date;\n\nnew \\DateTime();\nnew DateTime();\n");
    }

    /** PHP-CS-Fixer writes `Resource`, which is `N\Resource` here. */
    public function testKeepsTheAliasOfAClassCalledResource(): void
    {
        $this->assertAccepts("<?php\nnamespace N;\nuse Resource as R;\n\nclass Page extends R {}\n\nnew R();\n");
    }

    /** PHP-CS-Fixer writes `Foo`, which is `N\Clock` and not `Y\Date`. */
    public function testKeepsTheFirstAliasOfAClassImportedTwice(): void
    {
        $this->assertAccepts("<?php\nnamespace N;\nuse Y\\Date as Clock;\nuse Y\\Date;\nuse N\\Clock as Foo;\n\nnew Clock();\n");
    }

    /** PHP-CS-Fixer writes `T`, which is the template. */
    public function testKeepsTheBackslashOfAClassThatATemplateHides(): void
    {
        $this->assertAccepts("<?php\n/**\n * @template T\n *\n * @return \\T\n */\nfunction f() {}\n");
    }

    public function testShortensAClassInCodeThatATemplateIsNamedAfter(): void
    {
        $this->assertFixes(
            "<?php\n/** @template T */\nclass C\n{\n    public function f() { return new T(); }\n}\n",
            "<?php\n/** @template T */\nclass C\n{\n    public function f() { return new \\T(); }\n}\n",
        );
    }

    public function testShortensABuiltInTypeWrittenWithABackslash(): void
    {
        $this->assertFixes(
            "<?php\nnamespace N;\n/** @param int \$a */\nfunction f(\$a) {}\n",
            "<?php\nnamespace N;\n/** @param \\int \$a */\nfunction f(\$a) {}\n",
        );
    }

    /** PHP-CS-Fixer shortens this one, which then names another constant. */
    public function testLeavesTheNameOfAMemberBeforeADoubleColon(): void
    {
        $this->assertAccepts("<?php\nnamespace App;\nuse App\\Status as S;\necho Order::Status::LABEL;\n");
    }

    #[DataProvider('namespacesAfterAnUnfinishedLine')]
    public function testReadsANamespaceDeclaredAfterAnUnfinishedLine(string $declaration): void
    {
        $this->assertAccepts("<?php\ndeclare(strict_types=1)\n$declaration\n\nfunction f(\\DateTime \$a) { return new \\Lib\\Foo(); }\n");
    }

    /** @return iterable<string, array{string}> */
    public static function namespacesAfterAnUnfinishedLine(): iterable
    {
        yield 'a name' => ['namespace App;'];
        yield 'a qualified name' => ['namespace App\\Sub;'];
    }

    #[DataProvider('returnTypesAfterAUseList')]
    public function testShortensTheWholeReturnTypeOfAClosureWithAUseList(string $short, string $qualified): void
    {
        $file = "<?php\nnamespace App\\Service;\nuse App\\Entity\\User;\n\$f = function (int \$id) use (\$r): %s {};\n";

        $this->assertFixes(sprintf($file, $short), sprintf($file, $qualified));
    }

    /** @return iterable<string, array{string, string}> as PHP-CS-Fixer 3.95.33 writes them */
    public static function returnTypesAfterAUseList(): iterable
    {
        yield 'nullable' => ['?User', '?\\App\\Entity\\User'];
        yield 'union' => ['User|Guest', '\\App\\Entity\\User|\\App\\Service\\Guest'];
        yield 'intersection in a union' => ['(User&Guest)|null', '(\\App\\Entity\\User&\\App\\Service\\Guest)|null'];
    }

    /** `B` names the template all through the class, also after `"$x}"`. */
    public function testReadsABracketInAStringAsText(): void
    {
        $this->assertAccepts(
            "<?php\nnamespace N;\nuse A\\B;\n/** @template B */\nclass C\n{\n    public function f(\$x) { return \"\$x}\"; }\n\n    /** @return \\A\\B */\n    public function g() {}\n}\n",
        );
    }
}
