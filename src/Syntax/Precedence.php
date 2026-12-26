<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/**
 * How tightly PHP's operators bind, for the rules that put an expression where a
 * call stood. The levels tell apart only what those rules ask.
 *
 * @see https://www.php.net/manual/en/language.operators.precedence.php
 */
final class Precedence
{
    /** `yield`, `and`, `xor` and `or`. */
    public const WEAKER_THAN_ASSIGNMENT = 1;

    private const WEAKER_THAN_EQUALITY = 2;

    /** `===` and its like, which cannot be chained. */
    public const EQUALITY = 3;

    private const TIGHTER_THAN_EQUALITY = 4;

    public const CAST = 5;

    public const POW = 6;

    /**
     * Whether an operand has, outside its brackets, an operator that binds as
     * `$level` does or weaker.
     */
    public static function needsParentheses(Tokens $tokens, int $start, int $end, int $level): bool
    {
        for ($i = $start; $i <= $end; ++$i) {
            if ($tokens->is($i, ord('('), ord('['), ord('{'), T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES, T_ATTRIBUTE)) {
                $i = $tokens->blockEnd($i) ?? $end;

                continue;
            }

            $own = self::of($tokens, $i);
            if (0 !== $own && $own <= $level) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the token before or after an expression of `$level` would take a
     * part of it. Give no `$before` for a cast or a `**`, which stay whole after
     * any operator.
     */
    public static function splits(Tokens $tokens, ?int $before, ?int $after, int $level): bool
    {
        return (
            self::of($tokens, $before) >= $level
                || self::of($tokens, $after) >= $level
                // An offset, a member or a call binds tighter than any operator.
                || $tokens->is($after, ord('['), ord('{'), ord('('), T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)
        );
    }

    /** Whether the token is `=` or a compound assignment such as `.=`. */
    public static function isAssignment(Tokens $tokens, ?int $index): bool
    {
        return (
            $tokens->is($index, ord('='), T_COALESCE_EQUAL, T_CONCAT_EQUAL, T_POW_EQUAL)
                || $tokens->is($index, T_PLUS_EQUAL, T_MINUS_EQUAL, T_MUL_EQUAL, T_DIV_EQUAL, T_MOD_EQUAL)
                || $tokens->is($index, T_AND_EQUAL, T_OR_EQUAL, T_XOR_EQUAL, T_SL_EQUAL, T_SR_EQUAL)
        );
    }

    /** The level of the operator at `$index`, 0 when there is none. */
    private static function of(Tokens $tokens, ?int $index): int
    {
        // By kind, not text: the literal parts of a string can read `?` or `=`.
        return match (true) {
            $tokens->is($index, T_POW) => self::POW,
            $tokens->is($index, T_INT_CAST, T_BOOL_CAST, T_DOUBLE_CAST, T_STRING_CAST, T_ARRAY_CAST, T_OBJECT_CAST, ord('!'), ord('~'), ord('@'), T_INC, T_DEC)
                || $tokens->is($index, T_INSTANCEOF, ord('*'), ord('/'), ord('%'), ord('+'), ord('-'), T_SL, T_SR, ord('.'), '|>')
                || $tokens->is($index, ord('<'), ord('>'), T_IS_SMALLER_OR_EQUAL, T_IS_GREATER_OR_EQUAL)
                => self::TIGHTER_THAN_EQUALITY,
            $tokens->is($index, T_IS_EQUAL, T_IS_NOT_EQUAL, T_IS_IDENTICAL, T_IS_NOT_IDENTICAL, T_SPACESHIP) => self::EQUALITY,
            $tokens->is($index, T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG, T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG, ord('^'), ord('|'))
                || $tokens->is($index, T_BOOLEAN_AND, T_BOOLEAN_OR, T_COALESCE, ord('?'))
                || self::isAssignment($tokens, $index)
                || $tokens->is($index, T_FN, T_THROW, T_PRINT, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE)
                => self::WEAKER_THAN_EQUALITY,
            $tokens->is($index, T_YIELD, T_YIELD_FROM, T_LOGICAL_AND, T_LOGICAL_XOR, T_LOGICAL_OR) => self::WEAKER_THAN_ASSIGNMENT,
            default => 0,
        };
    }
}
