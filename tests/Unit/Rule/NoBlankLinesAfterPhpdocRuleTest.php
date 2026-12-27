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

    /** The formatter keeps the blank line there, or writes it. */
    public function testLeavesADocblockOnTheLineOfTheOpeningTag(): void
    {
        $this->assertAccepts("<?php /**\n * Doc.\n */\n\nclass Bar {}\n");
        $this->assertAccepts("<p></p>\n<?php  /** Doc. */\n\nclass Bar {}\n");
    }

    /** The formatter keeps it there too, or writes it. */
    public function testLeavesADocblockAfterASpaceOnTheLineOfAnImport(): void
    {
        $this->assertAccepts("<?php\nuse X; /**\n * Doc.\n */\n\nclass Bar {}\n");
        $this->assertAccepts("<?php\nuse X\\{Y, Z}; /** Doc. */\n\nclass Bar {}\n");
    }

    public function testJoinsADocblockOnTheLineOfAnotherStatement(): void
    {
        $this->assertFixes(
            "<?php\nuse X;/** Doc. */\nclass Bar {}\n",
            "<?php\nuse X;/** Doc. */\n\nclass Bar {}\n",
        );
        $this->assertFixes(
            "<?php\n\$a = 1; /** Doc. */\nclass Bar {}\n",
            "<?php\n\$a = 1; /** Doc. */\n\nclass Bar {}\n",
        );
        $this->assertFixes(
            "<?php\nclass A { use T; /** Doc. */\n    public \$a; }\n",
            "<?php\nclass A { use T; /** Doc. */\n\n    public \$a; }\n",
        );
    }
}
