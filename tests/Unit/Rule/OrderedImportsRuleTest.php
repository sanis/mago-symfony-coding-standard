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
     * constant into a function import.
     */
    #[DataProvider('listsOfAnotherKind')]
    public function testLeavesImportsItCannotMoveIntoAList(string $code): void
    {
        $this->assertAccepts($code);
    }

    /** @return iterable<string, array{string}> */
    public static function listsOfAnotherKind(): iterable
    {
        yield 'a constant into a list of functions' => ["<?php\nuse const C;\nuse function b, a;\n"];
        yield 'a class into a list of functions' => ["<?php\nuse function g, h;\nuse A;\n"];
    }
}
