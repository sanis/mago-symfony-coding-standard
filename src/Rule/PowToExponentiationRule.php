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
 * PHP-CS-Fixer `pow_to_exponentiation`: `pow($a, 2)` becomes `$a** 2`, with
 * parentheses around an operand that needs them.
 *
 * Ported from `PowToExponentiationFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PowToExponentiationRule extends AbstractFunctionCallRule
{
    /** Tokens an operand of `**` can be made of without parentheses. */
    private const OPERAND = [
        T_DNUMBER,
        T_LNUMBER,
        T_VARIABLE,
        T_STRING,
        T_CONSTANT_ENCAPSED_STRING,
        T_DOUBLE_CAST,
        T_INT_CAST,
        T_INC,
        T_DEC,
        T_NS_SEPARATOR,
        T_NAME_QUALIFIED,
        T_NAME_FULLY_QUALIFIED,
        T_NAME_RELATIVE,
        T_WHITESPACE,
        T_DOUBLE_COLON,
        T_LINE,
        T_COMMENT,
        T_DOC_COMMENT,
        T_OBJECT_OPERATOR,
        T_NULLSAFE_OBJECT_OPERATOR,
    ];

    protected function fixerName(): string
    {
        return 'pow_to_exponentiation';
    }

    protected function name(): string
    {
        return 'pow to exponentiation';
    }

    protected function message(): string
    {
        return 'Use `**` instead of `pow()`.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        $powers = array_values(array_filter(
            $calls->named('pow'),
            fn (FunctionCall $call): bool => (
                2 === count($call->arguments)
                && $call->hasOnlyPlainArguments()
                && !$this->unpacks($tokens, $call)
                && !Arguments::isAssignedByReference($tokens, $call)
            ),
        ));

        $comparisons = array_fill_keys(array_column(IsNullRule::rewritten($calls), 'name'), true);

        // A call and the calls inside it are one issue, so that any depth takes one pass.
        $outer = null;
        $nest = [];
        foreach ($powers as $call) {
            if (null !== $outer && !$outer->contains($call)) {
                yield $outer->name => $this->rewrite($tokens, $nest, $comparisons);
                $nest = [];
            }

            $outer = [] === $nest ? $call : $outer;
            $nest[] = $call;
        }

        if (null !== $outer) {
            yield $outer->name => $this->rewrite($tokens, $nest, $comparisons);
        }
    }

    /**
     * @param list<FunctionCall> $nest      the calls in source order
     * @param array<int, true>   $operators the name tokens of calls other rules turn into operators
     */
    private function rewrite(Tokens $tokens, array $nest, array $operators): Rewrite
    {
        $rewrite = new Rewrite($tokens);
        // Inner calls first: an outer one then knows of their `**` and adds parentheses.
        foreach (array_reverse($nest) as $call) {
            $rewrite->delete($call->name, $call->open, $call->close);
            if (null !== $call->trailingComma) {
                $rewrite->delete($call->trailingComma);
            }

            $rewrite->replace($call->arguments[0][1] + 1, '**');
            foreach ($call->arguments as [$start, $end]) {
                if ($this->needsParentheses($tokens, $start, $end, $operators)) {
                    $rewrite->prepend($start, '(');
                    $rewrite->append($end, ')');
                }
            }

            if (Precedence::splits($tokens, null, $tokens->next($call->close), Precedence::POW)) {
                $rewrite->prepend($call->name, '(');
                $rewrite->append($call->close, ')');
            }

            $operators[$call->name] = true;
        }

        return $rewrite;
    }

    /**
     * PHP-CS-Fixer leaves a call that unpacks or declares variadics anywhere
     * between its parentheses; the `...` of a first-class callable does neither.
     */
    private function unpacks(Tokens $tokens, FunctionCall $call): bool
    {
        for ($i = $call->open; $i < $call->close; ++$i) {
            if (
                $tokens->is($i, T_ELLIPSIS)
                && !(
                    $tokens->is($tokens->previous($i), ord('('))
                    && $tokens->is($tokens->next($i), ord(')'))
                )
            ) {
                return true;
            }
        }

        return false;
    }

    /** @param array<int, true> $operators the name tokens of calls that become operators */
    private function needsParentheses(Tokens $tokens, int $start, int $end, array $operators): bool
    {
        for ($i = $start; $i <= $end; ++$i) {
            if (isset($operators[$i])) {
                return true;
            }

            if ($tokens->is($i, ...self::OPERAND)) {
                continue;
            }

            if (in_array($tokens->all[$i]->text, ['(', '[', '{', '#['], true) || $tokens->is($i, T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES)) {
                $i = $tokens->blockEnd($i) ?? $end;

                continue;
            }

            if ('$' === $tokens->all[$i]->text) {
                $i = (int) $tokens->next($i);
                if ('{' === $tokens->all[$i]->text) {
                    $i = $tokens->blockEnd($i) ?? $end;

                    continue;
                }
            }

            // A leading `+`.
            if ('+' === $tokens->all[$i]->text && $tokens->previous($i) < $start) {
                continue;
            }

            return true;
        }

        return false;
    }
}
