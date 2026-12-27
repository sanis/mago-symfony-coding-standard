<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;

final class SingleImportPerStatementRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'single_import_per_statement';
    }

    /** PHP-CS-Fixer fails on this one: the comment would swallow a `;`. */
    public function testLeavesAGroupItCannotSplit(): void
    {
        $this->assertAccepts("<?php\nuse A\\{B, # c\n C};\n");
    }

    /** PHP-CS-Fixer splits these into other imports. */
    #[DataProvider('importsItWouldChange')]
    public function testLeavesImportsItWouldChange(string $code): void
    {
        $this->assertAccepts($code);
    }

    /** @return iterable<string, array{string}> */
    public static function importsItWouldChange(): iterable
    {
        yield 'a `function` without a space before it' => ["<?php\nuse A\\{function b, C};\n"];
        yield 'a comment that would hide the next import' => ["<?php\nuse A\\ // g\n{B}; use C\\D;\n"];
    }

    /** PHP-CS-Fixer moves the comment in front of `new B()`. */
    public function testLeavesAGroupWhoseCommentWouldHideCode(): void
    {
        $this->assertAccepts("<?php\nuse A\\ // why\n{B}; new B();\n");
    }
}
