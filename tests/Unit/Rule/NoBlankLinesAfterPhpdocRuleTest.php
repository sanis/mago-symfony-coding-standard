<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class NoBlankLinesAfterPhpdocRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'no_blank_lines_after_phpdoc';
    }

    public function testKeepsTheBlankLineBeforeAnImport(): void
    {
        $this->assertAccepts("<?php\n\n/** Header. */\n\nuse App\\Foo;\n");
    }

    public function testJoinsATraitUseToItsDocblock(): void
    {
        $this->assertFixes(
            "<?php\n\$a = new class(function () {}) {\n    /** Shared. */\n    use Shared;\n};\n",
            "<?php\n\$a = new class(function () {}) {\n    /** Shared. */\n\n    use Shared;\n};\n",
        );
    }
}
