<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\AbstractCodeRule;
use Sanis\MagoSymfony\Rewrite\Code;

/**
 * PHP-CS-Fixer `elseif`.
 *
 * Ported from `ElseifFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class ElseifRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'elseif';
    }

    protected function name(): string
    {
        return 'Elseif';
    }

    protected function message(): string
    {
        return 'Write `elseif` rather than `else if`.';
    }

    protected function apply(Code $code): void
    {
        for ($index = 0; $index < $code->count(); ++$index) {
            if (!$code->is($index, T_ELSE)) {
                continue;
            }

            $if = $code->next($index);
            if (null === $if || !$code->is($if, T_IF)) {
                continue;
            }

            $open = $code->next($if);
            if (null === $open || $code->isComment($index + 1) || $code->is($code->next($code->blockEnd($open)), ':')) {
                continue;
            }

            $code->change($index);
            // The whitespace right after `else`.
            if (($index + 1) !== $if) {
                $code->clear($index + 1);
            }

            $code->set($index, 'elseif', T_ELSEIF);
            $code->clear($if);

            if ($code->isComment((int) $code->previousNonWhitespace($if)) && $code->is($if + 1, T_WHITESPACE)) {
                $code->clear($if + 1);
            }
        }
    }
}
