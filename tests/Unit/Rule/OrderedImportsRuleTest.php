<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

final class OrderedImportsRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'ordered_imports';
    }

    /** A file in newer syntax than the worker's PHP parses is still checked. */
    public function testReportsAFileThatDoesNotParse(): void
    {
        $code = "<?php\nuse B;\nuse A;\nfunction {\n";

        self::assertSame(1, (new MagoWorkspace())->report(['Case' => $code], '8.1', ['symfony/ordered_imports'])['Case']);
    }

    /**
     * PHP-CS-Fixer moves a name into a list without its keyword, which turns a
     * constant into a function import, and reads no keyword behind a comment.
     */
    #[DataProvider('importsItWouldChange')]
    public function testLeavesImportsItWouldChange(string $code): void
    {
        $this->assertAccepts($code);
    }

    /** @return iterable<string, array{string}> */
    public static function importsItWouldChange(): iterable
    {
        yield 'a constant into a list of functions' => ["<?php\nuse const C;\nuse function b, a;\n"];
        yield 'a class into a list of functions' => ["<?php\nuse function g, h;\nuse A;\n"];
        yield 'a comment before `const`' => ["<?php\nuse /* c */ const A\\X, A\\Y;\nuse A\\M;\n"];
    }

    /** PHP-CS-Fixer fails on these two. */
    #[DataProvider('groupsWithSomethingAfterTheirBrace')]
    public function testLeavesAGroupWithSomethingAfterItsBrace(string $code): void
    {
        $this->assertAccepts($code);
    }

    /** @return iterable<string, array{string}> */
    public static function groupsWithSomethingAfterTheirBrace(): iterable
    {
        yield 'a comment' => ["<?php\nuse A\\{C, B} /* c */;\n"];
        yield 'a line comment' => ["<?php\nuse A\\{C, B} // c\n;\n"];
    }

    /** The comment would move in front of the code on the line of the other import. */
    public function testLeavesImportsWhoseCommentWouldHideCode(): void
    {
        $this->assertAccepts("<?php use B // c ?>\n<?php use A; echo 1 ?>\n");
    }

    public function testSortsAcrossAClosingTag(): void
    {
        $this->assertFixes("<?php\nuse A?>\n<?php\nuse B;\n", "<?php\nuse B?>\n<?php\nuse A;\n");
    }
}
