<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\AbstractCodeRule;
use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rewrite\Unfixable;

/**
 * PHP-CS-Fixer `no_useless_else` and `AbstractNoUselessElseFixer`.
 *
 * Ported from `NoUselessElseFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoUselessElseRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'no_useless_else';
    }

    protected function name(): string
    {
        return 'No useless else';
    }

    protected function message(): string
    {
        return 'The `else` is not needed: every branch before it already leaves.';
    }

    protected function apply(Code $code): void
    {
        for ($index = 0; $index < $code->count(); ++$index) {
            if (!$code->is($index, T_ELSE)) {
                continue;
            }

            $next = $code->next($index);
            // `else if` and `else:`.
            if (null === $next || $code->is($next, ':', T_IF)) {
                continue;
            }

            // Without this `else`, a following one would belong to the `if`
            // before it. PHP-CS-Fixer misses this.
            if ($this->isFollowedByElse($code, $next)) {
                continue;
            }

            if ($this->isEmptyElse($code, $next)) {
                $this->clearElse($code, $index);

                continue;
            }

            // PHP declares a function or class outside any condition before the
            // code around it runs, so such an `else` has to stay.
            if ($this->isSuperfluous($code, $index) && !$this->declaresSymbol($code, $next)) {
                $this->clearElse($code, $index);
            }
        }
    }

    private function isFollowedByElse(Code $code, int $body): bool
    {
        $end = $code->is($body, '{') ? $code->blockEnd($body) : $code->nextOf($body, ';', T_CLOSE_TAG);

        return null !== $end && $code->is($code->next($end), T_ELSE, T_ELSEIF);
    }

    private function isEmptyElse(Code $code, int $next): bool
    {
        if (!$code->is($next, '{')) {
            return $code->is($next, ';', T_CLOSE_TAG);
        }

        return $code->next($next) === $code->blockEnd($next);
    }

    private function clearElse(Code $code, int $index): void
    {
        $code->change($index);
        $code->clearAndMergeWhitespace($index);

        $open = $code->next($index);
        if (null === $open || !$code->is($open, '{')) {
            return;
        }

        $code->clearAndMergeWhitespace($code->blockEnd($open));
        $code->clearAndMergeWhitespace($open);
    }

    private function declaresSymbol(Code $code, int $open): bool
    {
        if (!$code->is($open, '{')) {
            return false;
        }

        for ($i = $open + 1, $close = $code->blockEnd($open); $i < $close; ++$i) {
            if ($code->is($i, T_FUNCTION)) {
                $name = $code->next($i);
                if (null !== $name && $code->is($name, '&')) {
                    $name = $code->next($name);
                }

                if (!$code->is($name, '(')) {
                    return true;
                }
            } elseif ($code->is($i, T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM) && !$this->isClassNameOrAnonymous($code, $i)) {
                return true;
            }
        }

        return false;
    }

    private function isClassNameOrAnonymous(Code $code, int $index): bool
    {
        $previous = $code->previous($index);
        if ($code->is($previous, T_DOUBLE_COLON)) {
            return true;
        }

        if ($code->is($previous, T_READONLY)) {
            $previous = $code->previous((int) $previous);
        }

        while (null !== $previous && ']' === $code->token($previous)->text) {
            $previous = $code->previous($code->blockStart($previous));
        }

        return $code->is($previous, T_NEW);
    }

    /** Whether every branch before the `else` ends by leaving. */
    private function isSuperfluous(Code $code, int $index): bool
    {
        $blockStart = $index;
        do {
            [$blockStart, $blockEnd] = $this->previousBlock($code, $blockStart);

            $last = $blockEnd;
            if ($code->is($last, '}')) {
                $last = (int) $code->previous($last);
            }

            // Does not end with `;`, or the branch is empty.
            if (!$code->is($last, ';') || $code->is($code->previous($last), '{')) {
                return false;
            }

            $leave = $code->previousOf($last, ';', T_BREAK, T_CLOSE_TAG, T_CONTINUE, T_EXIT, T_GOTO, T_IF, T_RETURN, T_THROW);
            if (null === $leave || $code->is($leave, ';', T_CLOSE_TAG, T_IF)) {
                return false;
            }

            if ($code->is($leave, T_THROW) && !$code->is($code->previous($leave), ';', '{')) {
                return false;
            }

            if (!$this->alwaysRuns($code, $leave)) {
                return false;
            }

            if ($this->isInConditional($code, $leave, $blockStart) || $this->isInConditionWithoutBraces($code, $leave, $blockStart)) {
                return false;
            }
        } while (!$code->is($blockStart, T_IF));

        // Where the whole `if` is itself a body without braces, what follows it
        // would leave the loop or condition around it. PHP-CS-Fixer misses this.
        return $code->is($code->previous($blockStart), '{', '}', ';', ':', T_OPEN_TAG);
    }

    /**
     * Whether the statement that leaves stands on its own. PHP-CS-Fixer also
     * takes the `exit` of `$a or exit;` and the `return` of a loop without
     * braces, which may not run.
     */
    private function alwaysRuns(Code $code, int $leave): bool
    {
        $previous = $code->previous($leave);
        if (null === $previous) {
            return false;
        }

        if ($code->is($previous, '{', '}', ';', T_OPEN_TAG)) {
            return true;
        }

        // The body of the `if` or `elseif` itself.
        return $code->is($previous, ')') && $code->is($code->previous($code->blockStart($previous)), T_IF, T_ELSEIF);
    }

    /** @return array{int, int} the keyword and the last token of the branch before `$index` */
    private function previousBlock(Code $code, int $index): array
    {
        $close = (int) $code->previous($index);
        $before = $code->is($close, '}') ? $code->blockStart($close) : $close;

        $open = $code->previousOf($before, T_IF, T_ELSE, T_ELSEIF) ?? throw new Unfixable('An `else` without `if`.');
        if ($code->is($open, T_IF)) {
            $else = $code->previous($open);
            if ($code->is($else, T_ELSE)) {
                $open = (int) $else;
            }
        }

        return [$open, $close];
    }

    private function isInConditional(Code $code, int $index, int $limit): bool
    {
        $candidate = $code->previousOf($index, ')', ';', ':');
        if ($code->is($candidate, ':')) {
            return true;
        }

        if (null === $candidate || !$code->is($candidate, ')')) {
            return false;
        }

        return $code->previous($code->blockStart($candidate)) > $limit;
    }

    private function isInConditionWithoutBraces(Code $code, int $index, int $limit): bool
    {
        do {
            if ($code->isComment($index) || $code->is($index, T_WHITESPACE)) {
                $index = (int) $code->previous($index);
            }

            if ($code->is($index, T_IF, T_ELSEIF, T_ELSE)) {
                return true;
            }

            if ($code->is($index, ';')) {
                return false;
            }

            if ($code->is($index, '{')) {
                $index = (int) $code->previous($index);
                // `do {` belongs to a loop, as `) {` of a `for` or `while` does.
                if ($code->is($index, T_DO)) {
                    --$index;

                    continue;
                }

                if (!$code->is($index, ')')) {
                    return false;
                }

                $index = (int) $code->previous($code->blockStart($index));
                if ($code->is($index, T_IF, T_ELSEIF)) {
                    return false;
                }
            } elseif ($code->is($index, ')')) {
                $index = (int) $code->previous($code->blockStart($index));
            } else {
                --$index;
            }
        } while ($index > $limit);

        return false;
    }
}
