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
 * Unlike PHP-CS-Fixer, leaves a target that holds a call, backticks, `++`, `--`
 * or an assignment, which would then run once instead of twice, and `&`, `|` and `^`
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
        $offsets = null;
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
                || $this->hasSideEffects($tokens, $start, $end)
            ) {
                continue;
            }

            // PHP-CS-Fixer finds where both sides of the `=` start by reading back.
            $offsets ??= $this->offsets($nodes);
            if (
                $leftFirst !== $this->readBack($tokens, $operator, $offsets)
                || $start !== $this->readBack($tokens, $equals, $offsets)
                || !$this->startsStatement($tokens, $nodes, $node, $start)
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
                && !$tokens->is($rightFirst, ord('('))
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

    /** Whether nothing before the target could take it as an operand, as PHP-CS-Fixer tells it. */
    private function startsStatement(Tokens $tokens, Nodes $nodes, Node $assignment, int $start): bool
    {
        $before = self::before($tokens, $start);
        if (null === $before || $tokens->is($before, ord(';'), ord('{'), ord('}'), ord('('), ord(')'), ord(','), T_OPEN_TAG, T_RETURN)) {
            return true;
        }

        // The `:` of a ternary or of a named argument starts no statement.
        if (!$tokens->is($before, ord(':')) || NodeKind::ExpressionStatement !== $nodes->parent($assignment)?->kind) {
            return false;
        }

        // `default:`, `case 1:` and the alternative syntax. A qualified name is several tokens there.
        $last = (int) self::before($tokens, $before);
        if (
            $tokens->is($last, T_DEFAULT, T_ELSE)
            || !$tokens->is($last, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE)
            && $tokens->is(self::before($tokens, $last), T_CASE)
        ) {
            return true;
        }

        $open = $tokens->is($last, ord(')')) ? $tokens->blockStart($last) : null;

        return null !== $open && $tokens->is(self::before($tokens, $open), T_DECLARE, T_ELSEIF, T_FOR, T_FOREACH, T_IF, T_SWITCH, T_WHILE);
    }

    private function hasSideEffects(Tokens $tokens, int $first, int $last): bool
    {
        for ($i = $first; $i <= $last; ++$i) {
            if ($tokens->is($i, ord('('), ord('`'), ord('='), T_INC, T_DEC, T_NEW, T_YIELD, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, T_EVAL, ...Tokens::COMPOUND_ASSIGNMENTS)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, true> the `]` that end an offset, not an array or a destructuring */
    private function offsets(Nodes $nodes): array
    {
        $offsets = [];
        foreach ($nodes->of(NodeKind::ArrayAccess, NodeKind::ArrayAppend) as $node) {
            $index = $nodes->last($node);
            if (null !== $index) {
                $offsets[$index] = true;
            }
        }

        return $offsets;
    }

    /**
     * Where PHP-CS-Fixer takes the operand before a token to start, which is not
     * always where it does: its `getBeforeOperatorRange()`.
     *
     * @param array<int, true> $offsets
     *
     * @return int|null null where that is inside a `namespace\` name
     */
    private function readBack(Tokens $tokens, int $index, array $offsets): ?int
    {
        $previous = self::before($tokens, $index);
        if (null === $previous || $tokens->is($previous, ord(','), ord('('), ord('['), ord('{'), T_ATTRIBUTE, T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES)) {
            return $index;
        }

        $start = $previous;
        while (null !== $previous && $this->isReadBack($tokens, $previous, $offsets)) {
            if ($tokens->is($previous, ord(')'), ord(']'), ord('}'))) {
                $open = $tokens->blockStart($previous);
                if (null === $open || $tokens->is($previous, ord(')')) && $tokens->is(self::before($tokens, $open), T_IF, T_ELSE, T_ELSEIF, T_FOR, T_FOREACH, T_WHILE)) {
                    break;
                }

                $previous = $open;
            }

            $start = $previous;
            $previous = self::before($tokens, $previous);
        }

        if (null === $previous) {
            return $start;
        }

        if ($tokens->is($previous, T_OBJECT_OPERATOR)) {
            return $this->readBack($tokens, $previous, $offsets);
        }

        if ($tokens->is($previous, T_DOUBLE_COLON)) {
            // It steps over what stands before `::`, but of a qualified name only the last part.
            $class = (int) self::before($tokens, $previous);
            if ($tokens->is($class, T_NAME_RELATIVE)) {
                return null;
            }

            return $this->readBack($tokens, $tokens->is($class, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED) ? $previous : $class, $offsets);
        }

        return $tokens->is($previous, T_NAME_RELATIVE) ? null : $start;
    }

    /** @param array<int, true> $offsets */
    private function isReadBack(Tokens $tokens, int $index, array $offsets): bool
    {
        if ($tokens->is($index, ord(']'))) {
            return isset($offsets[$index]);
        }

        if (!$tokens->is($index, ord(')'), ord('}'))) {
            return $tokens->is($index, T_VARIABLE, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, ord('$'));
        }

        $open = $tokens->blockStart($index);
        if (null === $open) {
            return false;
        }

        $before = self::before($tokens, $open);
        if ($tokens->is($index, ord('}'))) {
            return $tokens->is($before, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, ord('$'));
        }

        // The brackets of `(new A())` are of their own kind there.
        return (
            !$tokens->is($tokens->next($open), T_NEW)
                || $tokens->is($before, ord(')'), ord(']'), T_ARRAY, T_CLASS, T_ELSEIF, T_FOR, T_FOREACH, T_IF, T_STATIC, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE, T_SWITCH, T_VARIABLE, T_WHILE)
        );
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
