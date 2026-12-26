<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Precedence;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `array_push`: `array_push($a, $b);` becomes
 * `$a[] = $b;` where the returned count is not used.
 *
 * Ported from `ArrayPushFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class ArrayPushRule extends AbstractFunctionCallRule
{
    protected function fixerName(): string
    {
        return 'array_push';
    }

    protected function name(): string
    {
        return 'Array push';
    }

    protected function message(): string
    {
        return 'Append one value with `[]` instead of `array_push()`.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        foreach ($calls->named('array_push') as $call) {
            if (2 !== count($call->arguments) || null !== $call->trailingComma || !$call->hasOnlyPlainArguments()) {
                continue;
            }

            // Only a statement of its own: the call's value must go unused.
            $before = $this->before($tokens, $call->name);
            if (
                null !== $before
                && !$tokens->is($before, T_OPEN_TAG)
                && !in_array($tokens->all[$before]->text, [';', '{', '}', ')'], true)
                || self::inForHeader($tokens, $call->name)
            ) {
                continue;
            }

            $after = $tokens->next($call->close);
            if (null !== $after && ';' !== $tokens->all[$after]->text && !$tokens->is($after, T_CLOSE_TAG)) {
                continue;
            }

            $comma = $tokens->next($this->targetEnd($tokens, $call->open));
            [$start, $end] = $call->arguments[1];
            if (null === $comma || ',' !== $tokens->all[$comma]->text || Precedence::needsParentheses($tokens, $start, $end, Precedence::WEAKER_THAN_ASSIGNMENT)) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->delete($call->name, $call->open, $call->close);
            $rewrite->replace($comma, '[] =');
            // PHP-CS-Fixer joins the whitespace around the `,` in front of the `[]`.
            if ($tokens->is($comma - 1, T_WHITESPACE) && $tokens->is($comma + 1, T_WHITESPACE)) {
                $rewrite->prepend($comma, $tokens->all[$comma + 1]->text);
                $rewrite->delete($comma + 1);
            }

            yield $call->name => $rewrite;
        }
    }

    /** The last token of a first argument that `[]` can follow, such as `$a->b['c']`. */
    private function targetEnd(Tokens $tokens, int $index): int
    {
        $next = $tokens->next($index);
        while (
            null !== $next
            && (
                $tokens->is($next, T_VARIABLE, T_STRING, T_STATIC, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE)
                || in_array($tokens->all[$next]->text, ['$', '[', '(', '{'], true)
            )
        ) {
            if (in_array($tokens->all[$next]->text, ['[', '(', '{'], true)) {
                $next = (int) $tokens->blockEnd($next);
            }

            $index = $next;
            $next = $tokens->next($next);
        }

        if ($tokens->is($next, T_OBJECT_OPERATOR)) {
            return $this->targetEnd($tokens, (int) $next);
        }

        if ($tokens->is($next, T_DOUBLE_COLON)) {
            return $this->targetEnd($tokens, (int) $tokens->next((int) $next));
        }

        return $index;
    }
}
