<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\AbstractCodeRule;
use Sanis\MagoSymfony\Rewrite\Code;

/**
 * PHP-CS-Fixer `no_useless_return`.
 *
 * Ported from `NoUselessReturnFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoUselessReturnRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'no_useless_return';
    }

    protected function name(): string
    {
        return 'No useless return';
    }

    protected function message(): string
    {
        return 'Remove the `return;` at the end of a function.';
    }

    protected function apply(Code $code): void
    {
        for ($index = 0; $index < $code->count(); ++$index) {
            // `use function` imports nothing with a body.
            if (!$code->is($index, T_FUNCTION) || $code->is($code->previous($index), T_USE)) {
                continue;
            }

            $open = $code->nextOf($index, ';', '{');
            if (null !== $open && $code->is($open, '{')) {
                $this->fixFunction($code, $open, $code->blockEnd($open));
            }
        }
    }

    private function fixFunction(Code $code, int $start, int $end): void
    {
        for ($index = $end; $index > $start; --$index) {
            if (!$code->is($index, T_RETURN)) {
                continue;
            }

            $semicolon = $code->next($index);
            if (null === $semicolon || !$code->is($semicolon, ';') || $code->next($semicolon) !== $end) {
                continue;
            }

            if ($code->is($code->previous($index), T_ELSE, ')')) {
                continue;
            }

            $code->change($index);
            $code->clearAndMergeWhitespace($index);
            $code->clearAndMergeWhitespace($semicolon);
        }
    }
}
