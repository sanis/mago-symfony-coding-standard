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
     * Whether a call is assigned by reference, as in `$x = &f()`. PHP allows
     * that of a call, but what a fix leaves instead may not parse there, or
     * means something else. It also refuses some built-in functions there once
     * their name resolves when the file is compiled.
     */
    public static function isAssignedByReference(Tokens $tokens, FunctionCall $call): bool
    {
        $ampersand = $tokens->previous($call->name);

        return (
            $tokens->is($ampersand, T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG)
                && $tokens->is($tokens->previous((int) $ampersand), ord('='), ord('['), ord('('), ord(','), T_DOUBLE_ARROW)
        );
    }

    /** Whether what follows a call reads a member of its result, an offset, or calls it. */
    public static function isUsedFurther(Tokens $tokens, FunctionCall $call): bool
    {
        return $tokens->is($tokens->next($call->close), ord('('), T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR);
    }
}
