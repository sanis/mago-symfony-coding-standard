<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractEditRule;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_empty_phpdoc`: removes a docblock without content, and its
 * line when it is alone on it. As in PHP-CS-Fixer, the line stays when another
 * empty docblock was removed just before.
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
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_DOC_COMMENT) || !Preg::match('#^/\*\*[\s\*]*\*/$#', $token->text)) {
                $afterRemoved = $afterRemoved && $token->is(T_WHITESPACE);

                continue;
            }

            [$start, $end, $replacement] = $this->removal($tokens, $index);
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

            $afterRemoved = true;

            yield $index => [$start, $end, $replacement];
        }
    }
}
