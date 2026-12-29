<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

use Mago\Sdk\PHPVersion;
use Sanis\MagoSymfony\CurrentFile;

/**
 * Ranges of tokens that stand for an operand, for the rules that take one of
 * two equal operands away.
 */
final class Operands
{
    private const NAMES = [T_VARIABLE, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE, T_CLASS];

    private function __construct()
    {
    }

    /**
     * Whether two ranges hold the same code, comments, whitespace and
     * parentheses around them aside, as PHP-CS-Fixer's
     * `RangeAnalyzer::rangeEqualsRange` (MIT, see THIRD_PARTY_NOTICES.md).
     */
    public static function equal(Tokens $tokens, int $first, int $last, int $otherFirst, int $otherLast): bool
    {
        return self::code($tokens, $first, $last) === self::code($tokens, $otherFirst, $otherLast);
    }

    /** Takes a range away, but for the comments and whitespace in it. */
    public static function remove(Tokens $tokens, Rewrite $rewrite, int $first, int $last): void
    {
        for ($i = $first; $i <= $last; ++$i) {
            if (!$tokens->all[$i]->isIgnorable()) {
                $rewrite->delete($i);
            }
        }
    }

    public static function hasSideEffects(Tokens $tokens, int $first, int $last, ?PHPVersion $coalescing, ?ClassElements &$classes = null): bool
    {
        if (null !== $coalescing && !$tokens->parses) {
            return true;
        }

        for ($i = $first; $i <= $last; ++$i) {
            if (null === $coalescing) {
                if ($tokens->is($i, ord('('), ord('`'), ord('='), T_INC, T_DEC, T_NEW, T_YIELD, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, T_EVAL, ...Tokens::COMPOUND_ASSIGNMENTS)) {
                    return true;
                }

                continue;
            }

            if ($tokens->is($i, '$GLOBALS') && !$tokens->is($tokens->previous($i), T_DOUBLE_COLON)) {
                return true;
            }

            if (
                $tokens->all[$i]->isIgnorable()
                || $tokens->is($i, T_STATIC, T_DOUBLE_COLON, ...self::NAMES)
                || $tokens->is($i, T_LNUMBER, T_DNUMBER, T_CONSTANT_ENCAPSED_STRING, T_FILE, T_DIR, T_FUNC_C, T_CLASS_C, T_METHOD_C, T_NS_C, T_TRAIT_C)
                || $tokens->is($i, T_IS_IDENTICAL, T_IS_NOT_IDENTICAL, ord(']'), ord('}'))
                || $tokens->is($i, ord('['))
                && $tokens->is($tokens->previous($i), ord(']'), ord('}'), ...self::NAMES)
                || $tokens->is($i, ord('$'))
                && $tokens->is($tokens->next($i), ord('{'))
                || $tokens->is($i, ord('{'))
                && self::simpleName($tokens, $i, $first, $last)
            ) {
                continue;
            }

            if (!$tokens->is($i, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)) {
                return true;
            }

            $name = (int) $tokens->next($i);
            if (
                $coalescing->isAtLeast(PHPVersion::fromParts(8, 4))
                && (
                    !$tokens->is($name, T_STRING)
                    || ($classes ??= CurrentFile::classElements($tokens))->hasHooks($tokens->all[$name]->text)
                )
            ) {
                return true;
            }

            if ($tokens->is($name, T_VARIABLE) && ($tokens->is($i, T_NULLSAFE_OBJECT_OPERATOR) || !$tokens->is($tokens->next($name), ord(')')))) {
                return true;
            }
        }

        return false;
    }

    private static function simpleName(Tokens $tokens, int $open, int $first, int $last): bool
    {
        $before = $tokens->previous($open);
        $name = (int) $tokens->next($open);
        $after = (int) $tokens->next($name);
        if (!$tokens->is($before, ord('$'))) {
            return $tokens->is($name, T_LNUMBER, T_CONSTANT_ENCAPSED_STRING) && $tokens->is($after, ord('}'));
        }

        if ($before !== $first || !$tokens->is($name, T_STRING) || !$tokens->is($after, T_DOUBLE_COLON)) {
            return false;
        }

        $property = (int) $tokens->next($after);

        return $tokens->is($property, T_VARIABLE) && $tokens->next($property) === $last && $tokens->is($tokens->next($last), ord('='));
    }

    /** @return list<string> */
    public static function code(Tokens $tokens, int $first, int $last): array
    {
        while ($tokens->is($first, ord('(')) && $tokens->blockEnd($first) === $last) {
            $first = (int) $tokens->next($first);
            $last = (int) $tokens->previous($last);
        }

        $code = [];
        for ($i = $first; $i <= $last; ++$i) {
            if (!$tokens->all[$i]->isIgnorable()) {
                $code[] = $tokens->all[$i]->text;
            }
        }

        return $code;
    }
}
