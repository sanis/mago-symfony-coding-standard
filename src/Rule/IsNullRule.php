<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\FunctionCall;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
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
    /** Operators that bind tighter than `===`, or cannot stand next to it, `.` aside. */
    private const OPERATORS = [
        T_IS_EQUAL,
        T_IS_NOT_EQUAL,
        T_IS_IDENTICAL,
        T_IS_NOT_IDENTICAL,
        T_SPACESHIP,
        T_IS_SMALLER_OR_EQUAL,
        T_IS_GREATER_OR_EQUAL,
        T_SL,
        T_SR,
        T_POW,
        '<',
        '>',
        '+',
        '-',
        '*',
        '/',
        '%',
        '|>',
    ];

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
        $outer = null;
        foreach ($calls->named('is_null') as $call) {
            // A call inside one being rewritten waits, to see what surrounds it then.
            if (1 !== count($call->arguments) || !$call->hasOnlyPlainArguments() || true === $outer?->contains($call)) {
                continue;
            }

            $outer = $call;

            yield $call->name => $this->compare($tokens, $call);
        }
    }

    private function compare(Tokens $tokens, FunctionCall $call): Rewrite
    {
        $rewrite = new Rewrite($tokens);
        $left = $this->before($tokens, $call->name);
        $negated = null !== $left && '!' === $tokens->all[$left]->text;
        if ($negated) {
            $rewrite->deleteWhitespaceAfter($left);
            $rewrite->delete($left);
            $left = $this->before($tokens, $left);
        }

        $wrap =
            $tokens->is($left, T_INT_CAST, T_BOOL_CAST, T_DOUBLE_CAST, T_STRING_CAST, T_ARRAY_CAST, T_OBJECT_CAST, '!', '~', '@', '.', ...self::OPERATORS)
            || $tokens->is($tokens->next($call->close), T_INSTANCEOF, ...self::OPERATORS);

        if (null !== $call->trailingComma) {
            $rewrite->delete($call->trailingComma);
        }

        if (!$this->needsParentheses($tokens, $call)) {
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

    private function needsParentheses(Tokens $tokens, FunctionCall $call): bool
    {
        for ($i = $call->open; $i <= $call->close; ++$i) {
            if (in_array($tokens->all[$i]->text, ['?', '=', '??'], true)) {
                return true;
            }
        }

        return false;
    }
}
