<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Nodes;
use Sanis\MagoSymfony\Syntax\Operands;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `long_to_shorthand_operator`: `$a = $a + 1` becomes `$a += 1`.
 *
 * Unlike PHP-CS-Fixer, leaves a target that holds a call, `++`, `--` or an
 * assignment, which would then run once instead of twice, and `&`, `|` and `^`
 * of an offset with a quoted string.
 *
 * Ported from `LongToShorthandOperatorFixer` and `AbstractShortOperatorFixer`
 * (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class LongToShorthandOperatorRule extends AbstractTokenRule
{
    private const OPERATORS = ['+', '-', '*', '/', '&', '.', '%', '|', '^'];

    private const COMMUTATIVE = ['*', '|', '&', '^'];

    protected function fixerName(): string
    {
        return 'long_to_shorthand_operator';
    }

    protected function name(): string
    {
        return 'Long to shorthand operator';
    }

    protected function message(): string
    {
        return 'Use the shorthand assignment operator.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = new Nodes($tokens, $file);
        $binary = null;
        foreach ($nodes->of(NodeKind::Assignment) as $node) {
            $children = $nodes->children($node);
            if (3 !== count($children) || '=' !== $nodes->text($children[1])) {
                continue;
            }

            $value = $nodes->unwrap($children[2]);
            $operation = $nodes->binary($value);
            if (null === $operation || !in_array($operation[1], self::OPERATORS, true)) {
                continue;
            }

            [$left, $symbol, $right] = $operation;
            $start = $nodes->first($children[0]);
            $end = $nodes->last($children[0]);
            $equals = $nodes->first($children[1]);
            $operator = $nodes->first($nodes->children($value)[1]);
            $leftFirst = $nodes->first($left);
            $leftLast = $nodes->last($left);
            $rightFirst = $nodes->first($right);
            $rightLast = $nodes->last($right);
            if (
                null === $start
                || null === $end
                || null === $equals
                || null === $operator
                || null === $leftFirst
                || null === $leftLast
                || null === $rightFirst
                || null === $rightLast
                || !$this->startsStatement($tokens, $nodes, $node, $start)
                || $this->hasSideEffects($tokens, $start, $end)
            ) {
                continue;
            }

            // The operators after the one to shorten, up to the end of the brackets.
            $binary ??= $this->operators($tokens, $nodes);
            if ($this->goesOn($tokens, $operator, $binary)) {
                continue;
            }

            if (Operands::equal($tokens, $start, $end, $leftFirst, $leftLast)) {
                [$from, $to] = [$leftFirst, $leftLast];
            } elseif (
                in_array($symbol, self::COMMUTATIVE, true)
                && $this->isPlain($left, $leftFirst, $leftLast)
                && Operands::equal($tokens, $start, $end, $rightFirst, $rightLast)
            ) {
                [$from, $to] = [$rightFirst, $rightLast];
            } else {
                continue;
            }

            // `$s[0] = $s[0] & "\x7F"` masks a byte of a string, where `&=` is a fatal error.
            $other = $from === $leftFirst ? $rightFirst : $leftFirst;
            if (
                in_array($symbol, ['&', '|', '^'], true)
                && $tokens->is($end, ord(']'), ord('}'))
                && (
                    $tokens->is($other, T_CONSTANT_ENCAPSED_STRING)
                    || $tokens->is($other, ord('"'))
                )
            ) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($equals, $symbol.'=');
            $rewrite->delete($operator);
            Operands::remove($tokens, $rewrite, $from, $to);
            $this->spaceAfter($tokens, $rewrite, $equals);
            $this->spaceAfter($tokens, $rewrite, $end);

            yield $equals => $rewrite;
        }
    }

    /** Whether nothing before the target could take it as an operand. */
    private function startsStatement(Tokens $tokens, Nodes $nodes, Node $assignment, int $start): bool
    {
        $before = self::before($tokens, $start);
        if (null === $before || $tokens->is($before, ord(';'), ord('{'), ord('}'), ord('('), ord(')'), ord(','), T_OPEN_TAG, T_RETURN)) {
            return true;
        }

        // `case 1:` and `if ($a):`, not the `:` of a ternary or a named argument.
        return $tokens->is($before, ord(':')) && NodeKind::ExpressionStatement === $nodes->parent($assignment)?->kind;
    }

    private function hasSideEffects(Tokens $tokens, int $first, int $last): bool
    {
        for ($i = $first; $i <= $last; ++$i) {
            if ($tokens->is($i, ord('('), ord('='), T_INC, T_DEC, T_NEW, T_YIELD, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, T_EVAL)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, true> the tokens of the operators that take two operands */
    private function operators(Tokens $tokens, Nodes $nodes): array
    {
        $operators = [];
        foreach ($nodes->of(NodeKind::BinaryOperator, NodeKind::AssignmentOperator) as $node) {
            $index = $nodes->first($node);
            if (null !== $index) {
                $operators[$index] = true;
            }
        }

        foreach ($tokens->all as $index => $token) {
            if ($token->is(T_DOUBLE_ARROW)) {
                $operators[$index] = true;
            }
        }

        return $operators;
    }

    /** @param array<int, true> $operators */
    private function goesOn(Tokens $tokens, int $operator, array $operators): bool
    {
        for ($i = $tokens->next($operator); null !== $i; $i = $tokens->next($i)) {
            if ($tokens->is($i, ord(';'), ord(')'), ord(']'), ord('}'), T_CLOSE_TAG)) {
                return false;
            }

            if (isset($operators[$i]) || $tokens->is($i, ord('?'))) {
                return true;
            }

            if ($tokens->is($i, ord('('), ord('['), ord('{'), T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES, T_ATTRIBUTE)) {
                $i = $tokens->blockEnd($i) ?? $i;
            }
        }

        return false;
    }

    /** Whether the left operand is one PHP-CS-Fixer takes as a whole: no operator of its own, no `new`. */
    private function isPlain(Node $operand, int $first, int $last): bool
    {
        return $first === $last
            || in_array(
                $operand->kind,
                [NodeKind::Access, NodeKind::ArrayAccess, NodeKind::Call, NodeKind::Parenthesized, NodeKind::Array],
                true,
            );
    }

    /** One space after a token, unless a line break follows it. */
    private function spaceAfter(Tokens $tokens, Rewrite $rewrite, int $index): void
    {
        $spaces = [];
        for ($i = $index + 1; isset($tokens->all[$i]); ++$i) {
            if ('' === $rewrite->text($i)) {
                continue;
            }

            if (!$tokens->is($i, T_WHITESPACE)) {
                break;
            }

            $spaces[] = $i;
        }

        if ([] === $spaces) {
            $rewrite->append($index, ' ');
        } elseif (false === strpbrk(implode('', array_map(static fn (int $i): string => $tokens->all[$i]->text, $spaces)), "\r\n")) {
            $rewrite->replace($spaces[0], ' ');
            $rewrite->delete(...array_slice($spaces, 1));
        }
    }
}
