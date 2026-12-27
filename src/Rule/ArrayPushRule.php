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
 * Unlike PHP-CS-Fixer it leaves a first argument `[]` cannot follow.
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

            $target = $this->targetEnd($tokens, $call->open);
            $comma = $tokens->next($target);
            [$start, $end] = $call->arguments[1];
            if (null === $comma || ',' !== $tokens->all[$comma]->text || !$this->canAppend($tokens, (int) $tokens->next($call->open), $target) || Precedence::needsParentheses($tokens, $start, $end, Precedence::WEAKER_THAN_ASSIGNMENT)) {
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

    /**
     * Whether PHP can append to the expression `$first` to `$last`: not to a
     * literal, a constant or a first-class callable, nor to an offset of one.
     * A call passes, as PHP-CS-Fixer's own tests have it.
     */
    private function canAppend(Tokens $tokens, int $first, int $last): bool
    {
        if ($tokens->is($first, ord('['), ord('('))) {
            return false;
        }

        $writable = false;
        for ($i = $first; null !== $i && $i <= $last; $i = $tokens->next($i)) {
            if ($tokens->is($i, T_VARIABLE, ord('$'), T_OBJECT_OPERATOR)) {
                $writable = true;
                // The name of the property, which is no constant.
                if ($tokens->is($i, T_OBJECT_OPERATOR)) {
                    $i = (int) $tokens->next($i);
                    $i = $tokens->is($i, ord('{')) ? (int) $tokens->blockEnd($i) : ($tokens->is($i, T_STRING) ? $i : (int) $tokens->previous($i));
                }
            } elseif ($tokens->is($i, ord('('))) {
                if ($tokens->is($tokens->next($i), T_ELLIPSIS) && $tokens->is($tokens->next((int) $tokens->next($i)), ord(')'))) {
                    return false;
                }

                $writable = true;
                $i = (int) $tokens->blockEnd($i);
            } elseif ($tokens->is($i, ord('['), ord('{'))) {
                $i = (int) $tokens->blockEnd($i);
            } else {
                // A name is a constant unless a call or a static property follows.
                $writable = false;
                if ($tokens->is($i, T_DOUBLE_COLON) && $tokens->is($tokens->next($i), ord('{'))) {
                    $i = (int) $tokens->blockEnd((int) $tokens->next($i));
                } elseif ($tokens->is($i, T_DOUBLE_COLON) && !$tokens->is($tokens->next($i), T_VARIABLE, ord('$'))) {
                    $i = (int) $tokens->next($i);
                }
            }
        }

        return $writable;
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
