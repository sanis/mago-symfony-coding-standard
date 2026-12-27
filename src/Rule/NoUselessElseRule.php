<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\AbstractCodeRule;
use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rewrite\Statement;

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
        $owners = $this->owners($code);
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
            if (!isset($owners[$index]) || null !== $owners[$index][1]->outerElse) {
                continue;
            }

            if ($this->isEmptyElse($code, $next)) {
                if ($code->is($next, '{') || $this->standsOnItsOwn($code, $owners, $index)) {
                    $this->clearElse($code, $index);
                }

                continue;
            }

            // PHP declares a function or class outside any condition before the
            // code around it runs, so such an `else` has to stay.
            if (
                $this->isSuperfluous($code, $owners, $index)
                && $this->standsOnItsOwn($code, $owners, $index)
                && !$this->declaresSymbol($code, $next)
            ) {
                $this->clearElse($code, $index);
            }
        }
    }

    /** @return array<int, array{int, Statement}> the `if` each `else` belongs to */
    private function owners(Code $code): array
    {
        $owners = [];
        for ($index = 0; $index < $code->count(); ++$index) {
            $statement = $code->is($index, T_IF) ? Statement::at($code, $index) : null;
            if (null === $statement) {
                continue;
            }

            foreach ($statement->parts as $part) {
                if ($code->is($part['keyword'], T_ELSE)) {
                    $owners[$part['keyword']] = [$index, $statement];
                }
            }
        }

        return $owners;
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
            } elseif ($code->is($i, T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM) && !$code->isClassNameOrAnonymousClass($i)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether every branch before the `else` ends by leaving.
     *
     * @param array<int, array{int, Statement}> $owners
     */
    private function isSuperfluous(Code $code, array $owners, int $else): bool
    {
        do {
            if (!isset($owners[$else])) {
                return false;
            }

            [$if, $statement] = $owners[$else];
            foreach ($statement->parts as $part) {
                if ($part['keyword'] === $else) {
                    break;
                }

                if (!$this->leaves($code, $part['body'], $part['end'])) {
                    return false;
                }
            }

            $else = (int) $code->previous($if);
        } while ($code->is($else, T_ELSE));

        return true;
    }

    /** @param array<int, array{int, Statement}> $owners */
    private function standsOnItsOwn(Code $code, array $owners, int $else): bool
    {
        while (isset($owners[$else])) {
            $else = (int) $code->previous($owners[$else][0]);
        }

        // Where the whole `if` is itself a body without braces, what follows it
        // would leave the loop or condition around it. PHP-CS-Fixer misses this.
        return $code->is($else, '{', '}', ';', ':', T_OPEN_TAG);
    }

    /**
     * Whether the last statement of a branch leaves, and always runs.
     * PHP-CS-Fixer also takes the `exit` of `$a or exit;` and the `return` of a
     * loop without braces, which may not run.
     */
    private function leaves(Code $code, int $body, int $end): bool
    {
        $braced = $code->is($body, '{');
        $last = $braced ? (int) $code->previous($end) : $end;
        if (!$code->is($last, ';')) {
            return false;
        }

        $leave = $code->previousOf($last, ';', T_BREAK, T_CLOSE_TAG, T_CONTINUE, T_EXIT, T_GOTO, T_RETURN, T_THROW);
        if (null === $leave || $leave < $body || $code->is($leave, ';', T_CLOSE_TAG)) {
            return false;
        }

        if (!$braced) {
            return $leave === $body && !$code->is($leave, T_THROW);
        }

        $previous = $code->previous($leave);

        return $code->is($leave, T_THROW)
            ? $code->is($previous, ';', '{')
            : $code->is($previous, '{', '}', ';', T_OPEN_TAG);
    }
}
