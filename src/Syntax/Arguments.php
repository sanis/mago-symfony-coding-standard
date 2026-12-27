<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/**
 * What an argument of a call consists of, without the whitespace and comments
 * around it.
 */
final class Arguments
{
    private function __construct()
    {
    }

    /** @return array{int, int} the first and last token of an argument */
    public static function bounds(Tokens $tokens, FunctionCall $call, int $argument): array
    {
        [$start, $end] = $call->arguments[$argument];

        return [(int) $tokens->next($start - 1), (int) $tokens->previous($end + 1)];
    }

    /** The token an argument consists of, or null when it has more than one. */
    public static function token(Tokens $tokens, FunctionCall $call, int $argument): ?int
    {
        [$first, $last] = self::bounds($tokens, $call, $argument);

        return $first === $last ? $first : null;
    }

    /**
     * Whether only a call can stand where this one does: assigned or returned
     * by reference, as in `$x = &f()`, or cloned. PHP allows that of a call,
     * but not of what a constant, a cast or an operator would leave, or it
     * then means something else.
     */
    public static function mustStayCall(Tokens $tokens, FunctionCall $call): bool
    {
        $before = $tokens->previous($call->name);
        $after = $tokens->next($call->close);
        // Parentheses around the call change neither.
        while ($tokens->is($before, ord('(')) && $tokens->is($after, ord(')')) && $tokens->blockEnd((int) $before) === $after) {
            $before = $tokens->previous((int) $before);
            $after = $tokens->next((int) $after);
        }

        if (null === $before) {
            return false;
        }

        // `clone f()`, and `clone(f())` with its parentheses passed above.
        if ($tokens->is($before, T_CLONE)) {
            return true;
        }

        if ($tokens->is($before, T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG)) {
            return $tokens->is($tokens->previous($before), ord('='), ord('['), ord('('), ord(','), T_DOUBLE_ARROW);
        }

        // Returned as a whole; more than the call is no reference either way.
        return (
            $tokens->is($before, T_RETURN)
            && $tokens->is($after, ord(';'), T_CLOSE_TAG)
            && self::isInFunctionReturningByReference($tokens, $before)
                || $tokens->is($before, T_DOUBLE_ARROW)
                && (null === $after || $tokens->is($after, ord(')'), ord(']'), ord('}'), ord(','), ord(';'), T_CLOSE_TAG))
                && self::isBodyOfArrowFunctionReturningByReference($tokens, $before)
        );
    }

    /** Whether the innermost function around a `return` is declared with `&`. */
    private static function isInFunctionReturningByReference(Tokens $tokens, int $return): bool
    {
        for ($i = $return - 1; $i >= 0; --$i) {
            if (!$tokens->is($i, T_FUNCTION)) {
                continue;
            }

            $next = (int) $tokens->next($i);
            $byReference = '&' === $tokens->all[$next]->text;
            // The parameters, then the body, after what `use` and the return type hold.
            for ($open = $next; null !== $open && !$tokens->is($open, ord('{'), ord(';')); $open = $tokens->next($open)) {
                if ($tokens->is($open, ord('('))) {
                    $open = $tokens->blockEnd($open) ?? $open;
                }
            }

            if (null !== $open && $tokens->is($open, ord('{')) && $return > $open && $return < $tokens->blockEnd($open)) {
                return $byReference;
            }
        }

        return false;
    }

    private static function isBodyOfArrowFunctionReturningByReference(Tokens $tokens, int $arrow): bool
    {
        for ($i = $arrow - 1; $i >= 0; --$i) {
            if (!$tokens->is($i, T_FN)) {
                continue;
            }

            $next = (int) $tokens->next($i);
            if ('&' !== $tokens->all[$next]->text) {
                continue;
            }

            $open = (int) $tokens->next($next);
            $end = $tokens->is($open, ord('(')) ? $tokens->blockEnd($open) : null;
            // The first `=>` after the parameters is the one of this function.
            while (null !== $end && !$tokens->is($end, T_DOUBLE_ARROW)) {
                $end = $tokens->next($end);
            }

            if ($end === $arrow) {
                return true;
            }
        }

        return false;
    }

    /** Whether what follows a call reads a member of its result, an offset, or calls it. */
    public static function isUsedFurther(Tokens $tokens, FunctionCall $call): bool
    {
        return $tokens->is($tokens->next($call->close), ord('('), T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR);
    }
}
