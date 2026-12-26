<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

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
}
