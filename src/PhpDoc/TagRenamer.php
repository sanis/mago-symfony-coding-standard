<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

/**
 * Replaces tag names as a regular expression finds them.
 *
 * Ported from PHP-CS-Fixer's `GeneralPhpdocTagRenameFixer`
 * (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class TagRenamer
{
    private function __construct()
    {
    }

    /**
     * @param string                  $pattern      with a group `tag` for the name to replace
     * @param array<string, string>   $replacements by the name as the group matches it, lowercased
     *                                              for a case-insensitive pattern
     */
    public static function rename(string $pattern, array $replacements, string $docBlock): string
    {
        $replace = static fn (array $matches): string => (
            $replacements[$matches['tag']]
            ?? $replacements[strtolower($matches['tag'])]
            ?? $matches['tag']
        );

        return (
            preg_replace_callback($pattern.'u', $replace, $docBlock)
                ?? preg_replace_callback($pattern, $replace, $docBlock)
                ?? $docBlock
        );
    }
}
