<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\Arguments;
use Sanis\MagoSymfony\Syntax\FunctionCall;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Precedence;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `modernize_strpos`: `strpos($a, $b) === 0` becomes
 * `str_starts_with($a, $b)` and `!== false` becomes `str_contains()`. Symfony
 * leaves `stripos()` as it is.
 *
 * Ported from `ModernizeStrposFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class ModernizeStrposRule extends AbstractFunctionCallRule
{
    protected function fixerName(): string
    {
        return 'modernize_strpos';
    }

    protected function name(): string
    {
        return 'Modernize strpos';
    }

    protected function message(): string
    {
        return 'Use `str_starts_with()` or `str_contains()` instead of comparing `strpos()`.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        foreach ($calls->named('strpos') as $call) {
            if (2 !== count($call->arguments) || $this->unpacks($tokens, $call) || Arguments::isAssignedByReference($tokens, $call)) {
                continue;
            }

            $comparison = $this->comparison($tokens, $call->name, fn (int $index): ?int => $this->before($tokens, $index))
                ?? $this->comparison($tokens, $call->close, $tokens->next(...));
            if (null === $comparison) {
                continue;
            }

            [$operator, $operand] = $comparison;
            $before = $this->before($tokens, min($operand, $call->name));
            if (Precedence::splits($tokens, $before, $tokens->next(max($operand, $call->close)), Precedence::EQUALITY)) {
                continue;
            }

            $atStart = '0' === $tokens->all[$operand]->text;
            $negated = $tokens->is($operator, $atStart ? T_IS_NOT_IDENTICAL : T_IS_IDENTICAL);

            $function = $atStart ? 'str_starts_with' : 'str_contains';
            if ($calls->declaresGlobally($call->function, $function) || !$call->qualified && !$calls->reachesGlobal($call->name, $function)) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->delete($operator, $operand);
            $rewrite->replace($call->name, ($negated ? '!' : '').($call->qualified ? '\\' : '').$function);

            yield $call->name => $rewrite;
        }
    }

    private function unpacks(Tokens $tokens, FunctionCall $call): bool
    {
        foreach ($call->arguments as [$start]) {
            if ($tokens->is($tokens->next($start - 1), T_ELLIPSIS)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The `=== 0` or `!== false` on one side of the call.
     *
     * @param \Closure(int): ?int $step the next token away from the call
     *
     * @return array{int, int}|null the operator and the operand
     */
    private function comparison(Tokens $tokens, int $from, \Closure $step): ?array
    {
        $operator = $step($from);
        if (null === $operator || !$tokens->is($operator, T_IS_IDENTICAL, T_IS_NOT_IDENTICAL)) {
            return null;
        }

        $operand = $step($operator);
        if (null === $operand || '0' !== $tokens->all[$operand]->text && 'false' !== strtolower($tokens->all[$operand]->text)) {
            return null;
        }

        if ($tokens->is($tokens->previous($operand), T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)) {
            return null;
        }

        return [$operator, $operand];
    }
}
