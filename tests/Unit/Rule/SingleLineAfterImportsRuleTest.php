<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;

final class SingleLineAfterImportsRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'single_line_after_imports';
    }

    /** PHP-CS-Fixer writes the `;` into the comment, once more on every run. */
    #[DataProvider('lineCommentsBeforeAClosingTag')]
    public function testLeavesAnImportWithALineCommentBeforeItsClosingTag(string $code): void
    {
        $this->assertAccepts($code);
    }

    /** @return iterable<string, array{string}> */
    public static function lineCommentsBeforeAClosingTag(): iterable
    {
        yield '`//` on the line of the tag' => ["<?php use A\\B // c ?>\n"];
        yield '`#` on the line of the tag' => ["<?php use A\\B # c ?>\n"];
        yield 'a tag on the next line' => ["<?php use A\\B // c\n?>\n"];
    }

    public function testEndsAnImportAfterABlockComment(): void
    {
        $this->assertFixes("<?php use A\\B /* c */;\n\n?>\n", "<?php use A\\B /* c */ ?>\n");
    }

    #[DataProvider('importsAfterASpace')]
    public function testIndentsOnlyByWhatFollowsALineBreak(string $expected, string $input): void
    {
        $this->assertFixes($expected, $input);
    }

    /** @return iterable<string, array{string, string}> the expected code and the code */
    public static function importsAfterASpace(): iterable
    {
        yield 'on one line' => [
            "<?php namespace App; use B\\C;\nuse A\\D;\n\n",
            "<?php namespace App; use B\\C; use A\\D;\n",
        ];
        yield 'in the braces of a namespace' => [
            "<?php\nnamespace A { use B;\nuse A;\n\n}\n",
            "<?php\nnamespace A { use B; use A; }\n",
        ];
    }
}
