<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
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

    /** PHP-CS-Fixer writes a backslash before such a name, which does not parse. */
    public function testLeavesTheNameOfAMemberBeforeADoubleColon(): void
    {
        $this->assertAccepts("<?php\nnamespace N;\nuse Exception;\necho \$this->exception::class, \$a?->exception::B, A::exception::B;\n");
    }

    public function testLeavesTheNameOfAConstantInADocblockType(): void
    {
        $this->assertAccepts("<?php\nnamespace N;\nuse Exception;\n/** @var self::Exception \$x */\n");
    }

    #[DataProvider('listsOfImports')]
    public function testLeavesTheNamesOfAnImportStatement(string $code): void
    {
        $this->assertAccepts($code);
    }

    /** @return iterable<string, array{string}> */
    public static function listsOfImports(): iterable
    {
        yield 'a list of constants' => ["<?php\nnamespace N;\nuse const E_ALL, E_STRICT;\n"];
        yield 'a group of kinds' => ["<?php\nnamespace N;\nuse const Y;\nuse M\\{function x, Y};\n"];
    }

    public function testLeavesTheNameOfAnArgument(): void
    {
        $this->assertAccepts("<?php\nnamespace N;\nuse const E_ALL;\nfoo(E_ALL: 1);\n");
    }
}
