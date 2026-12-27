<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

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

    /** The formatter removes a blank line there, so it cannot be asked for. */
    #[DataProvider('importsThatEndAFile')]
    public function testLeavesAnImportThatNothingFollows(string $code): void
    {
        $this->assertAccepts($code);
    }

    /** @return iterable<string, array{string}> */
    public static function importsThatEndAFile(): iterable
    {
        yield 'at the end of the file' => ["<?php\n\nclass D extends E {}\n\nuse C\\E;\n"];
        yield 'before a comment on its line' => ["<?php\n\n\$a = 1;\n\nuse C\\E; // c\n"];
        yield 'a group after code' => ["<?php\n\n\$a = 1;\n\nuse C\\{E, F};\n"];
        yield 'before the brace of a namespace' => ["<?php\n\nnamespace A {\n    use B\\C;\n}\n"];
    }

    /** The two rules undid each other on every pass, and one round now settles. */
    public function testSettlesWithADocblockOnTheLineOfAnImport(): void
    {
        $mago = new MagoWorkspace();
        $rules = ['symfony/no_blank_lines_after_phpdoc', 'symfony/single_line_after_imports'];
        foreach (['', ' '] as $space) {
            foreach (["\n", "\n\n"] as $gap) {
                $code = "<?php\n\nuse X;$space/** Doc. */{$gap}class Bar {}\n";
                $fixed = $mago->fix(['Case' => $code], '8.1', $rules)['Case'];
                $formatted = $mago->format(['Case' => $fixed], '8.1')['Case'];

                self::assertSame(0, $mago->report(['Case' => $formatted], '8.1', $rules)['Case'], $formatted);
            }
        }
    }
}
