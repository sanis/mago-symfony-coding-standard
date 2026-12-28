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
 * PHP-CS-Fixer `is_null`: `is_null($a)` becomes `null === $a`, in parentheses
 * next to an operator that would split the comparison. As PHP-CS-Fixer, it adds
 * none before `.`, which changes the result of `is_null($a).'x'`.
 *
 * Ported from `IsNullFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class IsNullRule extends AbstractFunctionCallRule
{
    protected function fixerName(): string
    {
        return 'is_null';
    }

    protected function name(): string
    {
        return 'is_null';
    }

    protected function message(): string
    {
        return 'Compare with `null` instead of calling `is_null()`.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        $comparisonStarts = array_column(StringLengthToEmptyRule::rewritten($calls), 'before');
        $outer = null;
        foreach (self::rewritten($calls) as $call) {
            // A call inside one being rewritten waits, to see what surrounds it then.
            if (true === $outer?->contains($call)) {
                continue;
            }

            $outer = $call;

            yield $call->name => $this->compare($tokens, $call, in_array(self::beforeArgument($tokens, $call), $comparisonStarts, true));
        }
    }

    /**
     * The calls this rule turns into comparisons. A rule that removes the
     * brackets around one has to keep them apart, as both can happen in one pass.
     *
     * @return list<FunctionCall>
     */
    public static function rewritten(GlobalFunctionCalls $calls): array
    {
        return array_values(array_filter(
            $calls->named('is_null'),
            static fn (FunctionCall $call): bool => (
                1 === count($call->arguments)
                && ($call->hasOnlyPlainArguments() || null !== self::parameterName($calls->tokens, $call))
                && !Arguments::isAssignedByReference($calls->tokens, $call)
            ),
        ));
    }

    /** The `(` of the call, or the `:` behind the argument's name. */
    private static function beforeArgument(Tokens $tokens, FunctionCall $call): int
    {
        $name = self::parameterName($tokens, $call);

        return null === $name ? $call->open : (int) $tokens->next($name);
    }

    /**
     * The `value` of `is_null(value: $a)`, the name of the one parameter; no
     * other name reaches it.
     */
    private static function parameterName(Tokens $tokens, FunctionCall $call): ?int
    {
        $name = $tokens->next($call->open);
        if (null === $name || 'value' !== $tokens->all[$name]->text) {
            return null;
        }

        return $tokens->is($tokens->next($name), ord(':')) ? $name : null;
    }

    /** @param bool $startsComparison whether the argument starts a comparison that becomes `===` or `!==` */
    private function compare(Tokens $tokens, FunctionCall $call, bool $startsComparison): Rewrite
    {
        $rewrite = new Rewrite($tokens);
        $left = $this->before($tokens, $call->name);
        $after = $tokens->next($call->close);
        // `**`, `instanceof`, an offset, a member and a call bind tighter than `!`, which then stays.
        $negated =
            null !== $left
            && '!' === $tokens->all[$left]->text
            && !$tokens->is($after, T_INSTANCEOF)
            && !Precedence::splits($tokens, null, $after, Precedence::CAST);
        if ($negated) {
            $rewrite->deleteWhitespaceAfter($left);
            $rewrite->delete($left);
            $left = $this->before($tokens, $left);
        }

        $wrap = Precedence::splits($tokens, $left, $tokens->is($after, ord('.')) ? null : $after, Precedence::EQUALITY);

        if (null !== $call->trailingComma) {
            $rewrite->delete($call->trailingComma);
        }

        [$start, $end] = $call->arguments[0];
        $name = self::parameterName($tokens, $call);
        if (null !== $name) {
            $start = (int) $tokens->next($name) + 1;
            foreach ([$name, $start - 1] as $part) {
                $rewrite->delete($part);
                $rewrite->deleteWhitespaceAfter($part);
            }
        }

        if (
            !$startsComparison
            && !Precedence::needsParentheses($tokens, $start, $end, Precedence::EQUALITY)
            && !$this->fixerKeepsParentheses($tokens, $call)
        ) {
            $rewrite->deleteWhitespaceBefore($call->close);
            if (null !== $call->trailingComma) {
                $rewrite->deleteWhitespaceBefore($call->trailingComma);
            }

            $rewrite->delete($call->close);
            $rewrite->deleteWhitespaceBefore($call->open);
            $rewrite->deleteWhitespaceAfter($call->open);
            $rewrite->delete($call->open);
        }

        $rewrite->replace($call->name, ($wrap ? '(' : '').'null '.($negated ? '!==' : '===').' ');
        if ($wrap) {
            $rewrite->append($call->close, ')');
        }

        return $rewrite;
    }

    /** PHP-CS-Fixer also keeps them for a `?`, `=` or `??` inside brackets. */
    private function fixerKeepsParentheses(Tokens $tokens, FunctionCall $call): bool
    {
        for ($i = $call->open; $i <= $call->close; ++$i) {
            if (in_array($tokens->all[$i]->text, ['?', '=', '??'], true)) {
                return true;
            }
        }

        return false;
    }
}
