<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

/**
 * The summary at the top of a docblock.
 *
 * Ported from PHP-CS-Fixer's `DocBlock\ShortDescription` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class ShortDescription
{
    private function __construct()
    {
    }

    /** The position of the summary's last line, when there is a summary and something follows it. */
    public static function end(DocBlock $doc): ?int
    {
        $reachedContent = false;
        foreach ($doc->getLines() as $index => $line) {
            if ($reachedContent && ($line->containsATag() || !$line->containsUsefulContent())) {
                return $index - 1;
            }

            if ($line->containsATag()) {
                return null;
            }

            $reachedContent = $reachedContent || $line->containsUsefulContent();
        }

        return null;
    }
}
