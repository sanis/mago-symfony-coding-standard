<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\RequiresPhp;

final class GlobalNamespaceImportRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'global_namespace_import';
    }

    #[RequiresPhp('>= 8.4.0')]
    public function testQualifiesTheTypeOfASetHook(): void
    {
        $this->assertFixes(
            "<?php\nnamespace N;\nuse DateTime;\nclass B { public \$p { set(\\DateTime|string \$v) { } } }\n",
            "<?php\nnamespace N;\nuse DateTime;\nclass B { public \$p { set(DateTime|string \$v) { } } }\n",
        );
    }

    /** PHP-CS-Fixer leaves this one, and then removes the import. */
    public function testQualifiesTheTypeOfAByReferenceParameter(): void
    {
        $this->assertFixes(
            "<?php\nnamespace N;\nuse DateTime;\nfunction f(\\DateTime &...\$a) {}\n",
            "<?php\nnamespace N;\nuse DateTime;\nfunction f(DateTime &...\$a) {}\n",
        );
    }

    public function testLeavesTheNameOfAnArgument(): void
    {
        $this->assertAccepts("<?php\nnamespace N;\nuse const E_ALL;\nfoo(E_ALL: 1);\n");
    }
}
