<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

use Mago\Sdk\PHPVersion;

/**
 * Ranges of tokens that stand for an operand, for the rules that take one of
 * two equal operands away.
 */
final class Operands
{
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

    public static function hasSideEffects(Tokens $tokens, int $first, int $last, ?PHPVersion $coalescing): bool
    {
        if (null !== $coalescing && !$tokens->parses) {
            return true;
        }

        for ($i = $first; $i <= $last; ++$i) {
            if ($tokens->is($i, ord('('), ord('`'), ord('='), T_INC, T_DEC, T_NEW, T_YIELD, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, T_EVAL, ...Tokens::COMPOUND_ASSIGNMENTS)) {
                return true;
            }

            if (null === $coalescing) {
                continue;
            }

            if (
                $tokens->is($i, T_YIELD_FROM, T_PRINT, T_CLONE, T_STRING_CAST, ord('"'), T_START_HEREDOC, ord('.'), T_LINE, '|>')
                || $tokens->is($i, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)
                && $coalescing->isAtLeast(PHPVersion::fromParts(8, 4))
            ) {
                return true;
            }
        }

        return false;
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
