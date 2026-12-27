<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Imports\AbstractImportRule;
use Sanis\MagoSymfony\Imports\Buffer;
use Sanis\MagoSymfony\Imports\Imports;
use Sanis\MagoSymfony\Imports\Token;

/**
 * PHP-CS-Fixer `single_line_after_imports`: each import has a line of its own,
 * and one blank line follows the last.
 *
 * Unlike PHP-CS-Fixer it asks for none before the end of a file with other code,
 * or before the `}` of a namespace, where the formatter removes it.
 *
 * Ported from `SingleLineAfterImportsFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class SingleLineAfterImportsRule extends AbstractImportRule
{
    protected function fixerName(): string
    {
        return 'single_line_after_imports';
    }

    protected function name(): string
    {
        return 'Single line after imports';
    }

    protected function message(): string
    {
        return 'Put each import on its own line, and one blank line after the last.';
    }

    protected function apply(Buffer $tokens): void
    {
        $ending = Buffer::LINE_ENDING;
        $added = 0;
        foreach (Imports::indexes($tokens) as $index) {
            $index += $added;
            $indent = '';
            if ($tokens->isWhitespace($index - 1, " \t") && $tokens->is($index - 2, T_COMMENT)) {
                $indent = $tokens->text($index - 1);
            } elseif ($tokens->isWhitespace($index - 1)) {
                $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $tokens->text($index - 1)));
                $indent = count($lines) > 1 ? (string) end($lines) : '';
            }

            $semicolon = $tokens->nextOf($index, ';', T_CLOSE_TAG);
            if (null === $semicolon) {
                continue;
            }

            $insert = $semicolon;
            // With a `;` before the closing tag, the import ends as any other does.
            if ($tokens->is($semicolon, T_CLOSE_TAG)) {
                $last = (int) $tokens->previousNonWhitespace($semicolon);
                if ($tokens->isComment($last) && !str_starts_with($tokens->text($last), '/*')) {
                    continue;
                }

                if ($tokens->isWhitespace($insert - 1)) {
                    --$insert;
                }

                $tokens->insert($insert, new Token(ord(';'), ';'));
                ++$added;
            }

            if ($semicolon === ($tokens->count() - 1)) {
                $tokens->insert($insert + 1, new Token(T_WHITESPACE, $ending.$ending.$indent));
                ++$added;

                continue;
            }

            $newline = $ending;
            ++$insert;
            if ($tokens->isWhitespace($insert, " \t") && $tokens->isComment($insert + 1)) {
                ++$insert;
            }

            if ($tokens->isComment($insert)) {
                ++$insert;
            }

            // The formatter takes blank lines away before the end of a file and of
            // the braces of a namespace. PHP-CS-Fixer's tests ask for one at the
            // end of a file that holds nothing but imports, so only there it stays.
            $after = $tokens->nextNonWhitespace($insert);
            if (
                $tokens->isWhitespace($insert)
                && str_contains($tokens->text($insert), "\n")
                && (null === $after ? $this->holdsMoreThanImports($tokens) : $tokens->is($after, '}'))
            ) {
                continue;
            }

            // The formatter moves a docblock written against the `;` to a line of
            // its own, and adds no blank line after it, which
            // `no_blank_lines_after_phpdoc` would remove again.
            $following = $tokens->next($semicolon);
            if ($tokens->is($semicolon + 1, T_DOC_COMMENT) && !(null !== $following && $tokens->is($following, T_USE))) {
                continue;
            }

            if (null === $following || !$tokens->is($following, T_USE)) {
                $newline .= $ending;
            }

            if (!$tokens->isWhitespace($insert)) {
                $tokens->insert($insert, new Token(T_WHITESPACE, $newline.$indent));
                ++$added;

                continue;
            }

            $text = $tokens->text($insert);
            if (2 === substr_count($text, "\n")) {
                continue;
            }

            $meaningful = $tokens->next($insert);
            if (null !== $meaningful && $tokens->is($meaningful, T_USE) && substr_count($text, "\n") >= 1) {
                continue;
            }

            $tokens->set($insert, $newline.$indent.ltrim($text), T_WHITESPACE);
        }
    }

    /** Whether the file has code besides its opening tag, namespaces and imports. */
    private function holdsMoreThanImports(Buffer $tokens): bool
    {
        for ($index = 0, $count = $tokens->count(); $index < $count; ++$index) {
            if ($tokens->is($index, T_NAMESPACE) || $tokens->is($index, T_USE) && $tokens->hasRole($index, 'import')) {
                $index = $tokens->nextOf($index, ';', '{', T_CLOSE_TAG) ?? $index;
                // The braces of a group import.
                if ($tokens->is($index, '{') && $tokens->is($index - 1, T_NS_SEPARATOR)) {
                    $index = $tokens->nextOf($index, ';', T_CLOSE_TAG) ?? $index;
                }
            } elseif (!$tokens->is($index, T_OPEN_TAG, T_INLINE_HTML, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_CLOSE_TAG, ';', '}')) {
                return true;
            }
        }

        return false;
    }
}
