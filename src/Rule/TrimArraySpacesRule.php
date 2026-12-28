<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;

/**
 * PHP-CS-Fixer `trim_array_spaces`: `[ 1, 2 ]` becomes `[1, 2]`.
 *
 * The formatter does the same except next to a comment, which this rule
 * finishes.
 *
 * Ported from `TrimArraySpacesFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class TrimArraySpacesRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'trim_array_spaces';
    }

    protected function name(): string
    {
        return 'Trim array spaces';
    }

    protected function message(): string
    {
        return 'Write an array without spaces after its opening and before its closing bracket.';
    }

    protected function apply(Code $code): void
    {
        for ($index = 0, $count = $code->count(); $index < $count; ++$index) {
            $start = $index;
            if ($code->is($index, T_ARRAY)) {
                $start = $code->next($index);
                if (null === $start || '(' !== $code->text($start)) {
                    continue;
                }
            } elseif ('[' !== $code->text($index) || 'array' !== $code->token($index)->role) {
                continue;
            }

            $end = $code->blockEnd($start);
            $next = $start + 1;
            $nextMeaningful = $this->skipWhitespace($code, $start, 1);
            $previous = $end - 1;
            $previousMeaningful = $this->skipWhitespace($code, $end, -1);

            if (
                $this->isInlineWhitespace($code, $next)
                && (
                    !$code->isComment($nextMeaningful)
                    || $nextMeaningful === $previousMeaningful
                    || $this->isInlineWhitespace($code, $nextMeaningful + 1)
                    || str_starts_with($code->text($nextMeaningful), '/*')
                )
            ) {
                $code->change($start);
                $code->clear($next);
            }

            if ($this->isInlineWhitespace($code, $previous) && ',' !== $code->text($previousMeaningful)) {
                $code->change($end);
                $code->clear($previous);
            }
        }
    }

    private function isInlineWhitespace(Code $code, int $index): bool
    {
        return $code->is($index, T_WHITESPACE) && '' === trim($code->text($index), " \t");
    }

    private function skipWhitespace(Code $code, int $index, int $step): int
    {
        do {
            $index += $step;
        } while ($code->is($index, T_WHITESPACE));

        return $index;
    }
}
