<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;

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

    /** Behind other code the formatter keeps the blank line or removes it itself. */
    #[DataProvider('codeBeforeADocblock')]
    public function testLeavesADocblockAfterASpaceBehindOtherCode(string $code): void
    {
        $this->assertAccepts("<?php\n\n$code /** Doc. */\n\nclass Bar {}\n");
    }

    /** @return iterable<string, array{string}> */
    public static function codeBeforeADocblock(): iterable
    {
        yield 'an import' => ['use X\\{Y, Z};'];
        yield 'a namespace' => ['namespace Foo;'];
        yield 'a declare' => ['declare(strict_types=1);'];
        yield 'a constant' => ['const A = 1;'];
        yield 'a function' => ['function f() {}'];
        yield 'a class' => ['class A {}'];
    }

    public function testJoinsADocblockWrittenAgainstTheCodeBeforeIt(): void
    {
        $this->assertFixes(
            "<?php\nuse X;/** Doc. */\nclass Bar {}\n",
            "<?php\nuse X;/** Doc. */\n\nclass Bar {}\n",
        );
    }

    public function testJoinsAnIndentedDocblockUnderTheOpeningTag(): void
    {
        $this->assertFixes(
            "<?php\n  /** Doc. */\nclass Bar {}\n",
            "<?php\n  /** Doc. */\n\nclass Bar {}\n",
        );
    }
}
