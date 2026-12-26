<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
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
        $after = $tokens->next($call->close);
        // `**`, `instanceof` and an offset bind tighter than `!`, which then stays.
        $negated = null !== $left && '!' === $tokens->all[$left]->text && !$tokens->is($after, T_POW, T_INSTANCEOF, ord('['));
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
        if (!Precedence::needsParentheses($tokens, $start, $end, Precedence::EQUALITY) && !$this->fixerKeepsParentheses($tokens, $call)) {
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
