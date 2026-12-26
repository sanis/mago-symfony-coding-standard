<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class GlobalNamespaceImportRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'global_namespace_import';
    }

    public function testLeavesTheNameOfAnArgument(): void
    {
        $this->assertAccepts("<?php\nnamespace N;\nuse const E_ALL;\nfoo(E_ALL: 1);\n");
    }
}
