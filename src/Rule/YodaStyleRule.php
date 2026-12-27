<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rewrite\Token;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;

/**
 * PHP-CS-Fixer `yoda_style` with Symfony's defaults: `==`, `!=`, `===` and `!==`.
 *
 * Ported from `YodaStyleFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class YodaStyleRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'yoda_style';
    }

    protected function name(): string
    {
        return 'Yoda style';
    }

    protected function message(): string
    {
        return 'Put the value that is not a variable on the left of the comparison.';
    }

    private const COMPARISONS = [T_IS_EQUAL, T_IS_NOT_EQUAL, T_IS_IDENTICAL, T_IS_NOT_IDENTICAL];

    private const ASSIGNMENTS = [
        '=',
        T_AND_EQUAL,
        T_CONCAT_EQUAL,
        T_DIV_EQUAL,
        T_MINUS_EQUAL,
        T_MOD_EQUAL,
        T_MUL_EQUAL,
        T_OR_EQUAL,
        T_PLUS_EQUAL,
        T_POW_EQUAL,
        T_SL_EQUAL,
        T_SR_EQUAL,
        T_XOR_EQUAL,
        T_COALESCE_EQUAL,
    ];

    /** What binds weaker than a comparison, and so ends its operands. */
    private const WEAKER = [
        T_BOOLEAN_AND,
        T_BOOLEAN_OR,
        T_CASE,
        T_DOUBLE_ARROW,
        T_ECHO,
        T_ELLIPSIS,
        T_GOTO,
        T_LOGICAL_AND,
        T_LOGICAL_OR,
        T_LOGICAL_XOR,
        T_OPEN_TAG,
        T_OPEN_TAG_WITH_ECHO,
        T_PRINT,
        T_RETURN,
        T_THROW,
        T_COALESCE,
        T_YIELD,
        T_YIELD_FROM,
        T_REQUIRE,
        T_REQUIRE_ONCE,
        T_INCLUDE,
        T_INCLUDE_ONCE,
        '&',
        '|',
        '^',
        '?',
        ':',
        ',',
        ';',
        ...self::ASSIGNMENTS,
    ];

    protected function apply(Code $code): void
    {
        for ($i = $code->count() - 1; $i > 1; --$i) {
            if (!$code->is($i, ...self::COMPARISONS)) {
                continue;
            }

            $right = [(int) $code->next($i), $this->comparisonEnd($code, $i)];
            $left = [$this->comparisonStart($code, $i), (int) $code->previous($i)];

            if ($right[1] < $right[0]) {
                continue;
            }

            if ($this->isListStatement($code, ...$left) || $this->isListStatement($code, ...$right)) {
                continue;
            }

            $leftIsVariable = $this->isVariable($code, ...$left);
            $rightIsVariable = $this->isVariable($code, ...$right);
            // Only a variable on one side, and only when it is on the left.
            if ($leftIsVariable === $rightIsVariable || !$leftIsVariable || $code->is($left[0], '(')) {
                continue;
            }

            if ($this->readsVariable($code, ...$right)) {
                continue;
            }

            $code->change($i);
            $this->swap($code, $left, $right);
            $i = $left[0];
        }
    }

    /**
     * @param array{int, int} $left
     * @param array{int, int} $right
     */
    private function swap(Code $code, array $left, array $right): void
    {
        $newRight = $this->fixedPart($code->partialCode(...$left));
        $newLeft = $this->fixedPart($code->partialCode(...$right));

        foreach ([$right, $left] as [$start, $end]) {
            for ($i = $start; $i <= $end; ++$i) {
                $code->clear($i);
            }
        }

        $before = $code->previousNonEmpty($left[0]);
        if (null !== $before && $this->joins($code->token($before)->text, $newLeft[0]->text)) {
            array_unshift($newLeft, Token::of(' ', T_WHITESPACE));
        }

        $after = $code->nextNonEmpty($right[1]);
        if (null !== $after && $this->joins($newRight[count($newRight) - 1]->text, $code->token($after)->text)) {
            $newRight[] = Token::of(' ', T_WHITESPACE);
        }

        $code->insert($right[0], ...$newRight);
        $code->insert($left[0], ...$newLeft);
    }

    private function joins(string $first, string $second): bool
    {
        return 1 === preg_match('~[\w\x80-\xff]$~D', $first) && 1 === preg_match('~^[\\\\\w\x80-\xff]~', $second);
    }

    /** @return list<Token> the tokens of one operand, with the comparisons in it fixed too */
    private function fixedPart(string $part): array
    {
        $code = new Code('<?php '.$part.';');
        $this->apply($code);

        return $code->copy(1, $code->count() - 2);
    }

    private function comparisonEnd(Code $code, int $index): int
    {
        for (++$index, $count = $code->count(); $index < $count; ++$index) {
            if ($code->is($index, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT)) {
                continue;
            }

            if ($code->is($index, ...self::WEAKER) || $code->isBlockEnd($index)) {
                break;
            }

            if ($code->isBlockStart($index)) {
                $index = $code->blockEnd($index);
            }
        }

        $previous = (int) $code->previous($index);

        return $code->is($previous, T_CLOSE_TAG) ? (int) $code->previous($previous) : $previous;
    }

    private function comparisonStart(Code $code, int $index): int
    {
        $operandFound = false;
        for (--$index; $index >= 0; --$index) {
            if ($code->is($index, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT)) {
                continue;
            }

            // The colon of a named argument ends the operand like a ternary's.
            if ($code->is($index, ...self::WEAKER) || ':' === $code->token($index)->text && $this->isNameColon($code, $index)) {
                break;
            }

            if ($code->isBlockStart($index)) {
                break;
            }

            if (!$code->isBlockEnd($index)) {
                $operandFound = true;

                continue;
            }

            // A `}` before the operand closes a statement, not a part of it.
            if ($operandFound && $code->is($index, '}')) {
                break;
            }

            $index = $code->blockStart($index);
        }

        return (int) $code->next($index);
    }

    private function isNameColon(Code $code, int $index): bool
    {
        $name = $code->previous($index);

        return $code->is($name, T_STRING) && $code->is($code->previous((int) $name), '(', ',');
    }

    private function isListStatement(Code $code, int $start, int $end): bool
    {
        for ($i = $start; $i <= $end; ++$i) {
            if ($code->is($i, T_LIST)) {
                return true;
            }

            // `[$a, $b] = ...`
            if ('array' === $code->token($i)->role && '[' === $code->token($i)->text && $code->is($code->next($code->blockEnd($i)), '=')) {
                return true;
            }
        }

        return false;
    }

    private function isVariable(Code $code, int $start, int $end): bool
    {
        if ($start === $end) {
            return $code->is($start, T_VARIABLE);
        }

        if ($code->is($start, '(')) {
            return true;
        }

        $index = $start;
        $expectName = false;
        while ($index <= $end) {
            if ($code->isComment($index) || $code->is($index, T_WHITESPACE) || $code->isEmpty($index)) {
                ++$index;

                continue;
            }

            if ($index === $end) {
                return $code->is($index, $expectName ? T_STRING : T_VARIABLE);
            }

            $next = (int) $code->next($index);

            // `self::` or `ClassName::`
            if ($code->is($index, T_STRING) && $code->is($next, T_DOUBLE_COLON)) {
                $index = (int) $code->next($next);

                continue;
            }

            if (
                $code->is($index, T_NS_SEPARATOR)
                && $code->is($next, T_STRING)
                || $code->is($index, T_STRING)
                && $code->is($next, T_NS_SEPARATOR)
            ) {
                $index = $next;

                continue;
            }

            if ($code->is($index, T_STRING, T_VARIABLE) && $code->is($next, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)) {
                $index = (int) $code->next($next);
                $expectName = true;

                continue;
            }

            // `$a[...]` or `$c->a[...]`
            if ($code->is($index, $expectName ? T_STRING : T_VARIABLE) && $code->is($next, '[')) {
                $index = $code->blockEnd($next);
                if ($index === $end) {
                    return true;
                }

                $index = (int) $code->next($index);
                if (!$code->is($index, '[', T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)) {
                    return false;
                }

                $index = (int) $code->next($index);
                $expectName = true;

                continue;
            }

            // `$a->{...}`
            if ($expectName && '{' === $code->token($index)->text && 'dynamic' === $code->token($index)->role) {
                $index = $code->blockEnd($index);
                if ($index === $end) {
                    return true;
                }

                $index = (int) $code->next($index);
                if (!$code->is($index, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)) {
                    return false;
                }

                $index = (int) $code->next($index);

                continue;
            }

            break;
        }

        return !$this->isConstant($code, $start, $end);
    }

    private function readsVariable(Code $code, int $start, int $end): bool
    {
        for ($i = $start; $i <= $end; ++$i) {
            if ($code->is($i, T_VARIABLE, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)) {
                return true;
            }
        }

        return false;
    }

    private function isConstant(Code $code, int $start, int $end): bool
    {
        $expectArray = false;
        $expectNumber = false;
        $expectNothing = false;

        for ($i = $start; $i <= $end; ++$i) {
            if ($code->isComment($i) || $code->is($i, T_WHITESPACE)) {
                continue;
            }

            if ($expectNothing) {
                return false;
            }

            $text = $code->token($i)->text;
            if ($expectArray) {
                if ($code->is($i, '(', ')') || ']' === $text && 'array' === $code->token($i)->role) {
                    continue;
                }

                return false;
            }

            if ($code->is($i, T_ARRAY) || '[' === $text && 'array' === $code->token($i)->role) {
                $expectArray = true;

                continue;
            }

            if ($expectNumber && !$code->is($i, T_LNUMBER, T_DNUMBER)) {
                return false;
            }

            if ('-' === $text) {
                $expectNumber = true;

                continue;
            }

            if (
                $code->is($i, T_LNUMBER, T_DNUMBER, T_CONSTANT_ENCAPSED_STRING)
                || $code->is($i, T_STRING)
                && in_array($text, ['true', 'false', 'null'], true)
            ) {
                $expectNothing = true;

                continue;
            }

            return false;
        }

        return true;
    }
}
