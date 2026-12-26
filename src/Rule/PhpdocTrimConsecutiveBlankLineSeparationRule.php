<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\Line;
use Sanis\MagoSymfony\PhpDoc\ShortDescription;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_trim_consecutive_blank_line_separation`: one blank line
 * is enough after the summary, the description and between annotations.
 *
 * Ported from `PhpdocTrimConsecutiveBlankLineSeparationFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocTrimConsecutiveBlankLineSeparationRule extends AbstractDocBlockRule
{
    protected function fixerName(): string
    {
        return 'phpdoc_trim_consecutive_blank_line_separation';
    }

    protected function name(): string
    {
        return 'PHPDoc consecutive blank lines';
    }

    protected function message(): string
    {
        return 'Keep one blank line between the parts of a docblock.';
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        $doc = new DocBlock($docBlock);
        $summaryEnd = ShortDescription::end($doc);
        if (null !== $summaryEnd) {
            $this->collapse($doc, $summaryEnd, $this->nonBlankLineAfter($doc, $summaryEnd));
            $this->collapseAfterDescription($doc, $summaryEnd);
        }

        $annotationStart = $this->firstAnnotationOrEnd($doc);
        $last = $this->lastContentBefore($doc, count($doc->getLines()) - 1);
        if (null !== $last && $annotationStart !== $last) {
            $this->collapse($doc, $annotationStart, $last);
        }

        return $doc->getContent();
    }

    private function collapseAfterDescription(DocBlock $doc, int $summaryEnd): void
    {
        $annotationStart = $this->firstAnnotationOrEnd($doc);
        $descriptionEnd = $this->lastContentBefore($doc, $annotationStart);
        if (
            null !== $descriptionEnd
            && $summaryEnd !== $descriptionEnd
            && $annotationStart !== (count($doc->getLines()) - 1)
        ) {
            $this->collapse($doc, $descriptionEnd, $annotationStart);
        }
    }

    /** Removes each blank line between the two that another blank line follows. */
    private function collapse(DocBlock $doc, int $from, ?int $to): void
    {
        for ($index = $from + 1; $index < $to; ++$index) {
            $line = $doc->getLine($index);
            $next = $doc->getLine($index + 1);
            if (null !== $line && null !== $next && $this->isBlank($line) && $this->isBlank($next)) {
                $line->remove();
            }
        }
    }

    private function isBlank(Line $line): bool
    {
        return !$line->isTheEnd() && !$line->containsUsefulContent();
    }

    private function nonBlankLineAfter(DocBlock $doc, int $after): ?int
    {
        foreach ($doc->getLines() as $index => $line) {
            if ($index > $after && ($line->containsATag() || !$this->isBlank($line))) {
                return $index;
            }
        }

        return null;
    }

    private function firstAnnotationOrEnd(DocBlock $doc): int
    {
        foreach ($doc->getLines() as $index => $line) {
            if ($line->containsATag()) {
                return $index;
            }
        }

        return count($doc->getLines()) - 1;
    }

    private function lastContentBefore(DocBlock $doc, int $before): ?int
    {
        for ($index = $before - 1; $index >= 0; --$index) {
            if ($doc->getLine($index)?->containsUsefulContent() === true) {
                return $index;
            }
        }

        return null;
    }
}
