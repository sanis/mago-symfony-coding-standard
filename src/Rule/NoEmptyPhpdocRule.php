<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Span;
use Sanis\MagoSymfony\PhpDoc\AbstractEditRule;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Syntax\CommentRemoval;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_empty_phpdoc`: removes a docblock without content, and its
 * line when it is alone on it. As in PHP-CS-Fixer, the line stays when another
 * empty docblock was removed just before. Unlike PHP-CS-Fixer it leaves a
 * docblock without which the code would be read as other tokens.
 *
 * Ported from `NoEmptyPhpdocFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoEmptyPhpdocRule extends AbstractEditRule
{
    protected function fixerName(): string
    {
        return 'no_empty_phpdoc';
    }

    protected function name(): string
    {
        return 'No empty PHPDoc';
    }

    protected function message(): string
    {
        return 'Remove the empty docblock.';
    }

    protected function edits(Tokens $tokens): iterable
    {
        // Whether only whitespace separates the token from a removed docblock.
        $afterRemoved = false;
        $gone = [];
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_DOC_COMMENT) || !Preg::match('#^/\*\*[\s\*]*\*/$#', $token->text)) {
                $afterRemoved = $afterRemoved && $token->is(T_WHITESPACE);

                continue;
            }

            [$start, $end, $replacement] = $this->removal($tokens, $index);
            if (CommentRemoval::joinTokens($tokens, $gone, [$index => $replacement])) {
                $afterRemoved = false;

                continue;
            }

            $gone[$index] = $replacement;
            $before = $tokens->all[$index - 1] ?? null;
            $after = $tokens->all[$index + 1] ?? null;
            if (
                !$afterRemoved
                && null !== $before
                && null !== $after
                && $before->is([T_OPEN_TAG, T_WHITESPACE])
                && str_contains($before->text, "\n")
                && $after->is(T_WHITESPACE)
                && Preg::match('/^\R/', $after->text, $newLine)
            ) {
                // The indentation before and the line break after go with it.
                $start = $before->pos;
                $replacement = Preg::replace('/\h*$/', '', $before->text);
                $end += strlen($newLine[0]);
            }

            if (null !== $before && null !== $after && self::touches($before) && self::touches($after)) {
                if (!$before->is([T_COMMENT, T_DOC_COMMENT])) {
                    $start = $before->pos;
                    $replacement = $before->text.$replacement;
                }

                if (!$after->is([T_COMMENT, T_DOC_COMMENT])) {
                    $end += strlen($after->text);
                    $replacement .= $after->text;
                }
            }

            $afterRemoved = true;

            yield $index => [$start, $end, $replacement];
        }
    }

    private static function touches(\PhpToken $token): bool
    {
        return !$token->is([T_WHITESPACE, T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO]);
    }

    /**
     * The built-in `no-empty-comment`, which the preset switches off, deletes
     * the docblock too where a project turns it on, and Mago skips a fix that
     * overlaps another unless both make the very same edit. So the docblock is
     * deleted by an edit of its own, apart from what changes around it; the
     * replacement goes before it.
     */
    protected function textEdits(\PhpToken $token, int $start, int $end, string $replacement): array
    {
        $after = $token->pos + strlen($token->text);

        return [
            TextEdit::replace(new Span($start, $token->pos), $replacement),
            TextEdit::delete(new Span($token->pos, $after)),
            TextEdit::delete(new Span($after, $end)),
        ];
    }
}
