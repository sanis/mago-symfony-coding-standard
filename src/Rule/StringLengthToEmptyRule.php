<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\Arguments;
use Sanis\MagoSymfony\Syntax\FunctionCall;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Precedence;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `string_length_to_empty`: `strlen($a) === 0` becomes
 * `$a === ''`, and so for the other comparisons that mean empty or not.
 *
 * Ported from `StringLengthToEmptyFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class StringLengthToEmptyRule extends AbstractFunctionCallRule
{
    protected function fixerName(): string
    {
        return 'string_length_to_empty';
    }

    protected function name(): string
    {
        return 'String length to empty';
    }

    protected function message(): string
    {
        return 'Compare the string with an empty one instead of measuring its length.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        $comparisons = array_fill_keys(array_column(IsNullRule::rewritten($calls), 'name'), true);
        foreach (self::rewritten($calls) as ['call' => $call, 'operator' => $operator, 'operand' => $operand, 'replacement' => $replacement]) {
            $rewrite = new Rewrite($tokens);
            $rewrite->replace($operator, $replacement);
            $rewrite->replace($operand, "''");
            $rewrite->delete($call->name);
            if (!$this->keepsParentheses($tokens, $call->open, $call->close, $comparisons)) {
                $rewrite->delete($call->open, $call->close);
            }

            if (null !== $call->trailingComma) {
                $rewrite->delete($call->trailingComma);
            }

            yield $call->name => $rewrite;
        }
    }

    /**
     * The calls this rule rewrites, with the comparison around each and the token
     * before that. A rule that removes the brackets around one has to know, as
     * both can happen in one pass.
     *
     * @return list<array{call: FunctionCall, before: int|null, operator: int, operand: int, replacement: string}>
     */
    public static function rewritten(GlobalFunctionCalls $calls): array
    {
        $tokens = $calls->tokens;
        $rewritten = [];
        foreach ($calls->named('strlen') as $call) {
            if (1 !== count($call->arguments) || !$call->hasOnlyPlainArguments() || Arguments::isAssignedByReference($tokens, $call)) {
                continue;
            }

            $left = self::before($tokens, $call->name);
            $right = $tokens->next($call->close);
            if (self::isComparison($tokens, $left)) {
                $operator = (int) $left;
                $operand = self::before($tokens, $operator);
                $outer = null === $operand ? [] : [self::before($tokens, $operand), $right];
                $yoda = true;
            } elseif (self::isComparison($tokens, $right)) {
                $operator = (int) $right;
                $operand = $tokens->next($operator);
                $outer = null === $operand ? [] : [$left, $tokens->next($operand)];
                $yoda = false;
            } else {
                continue;
            }

            if (
                null === $operand
                || !in_array($tokens->all[$operand]->text, ['0', '1'], true)
                || Precedence::splits($tokens, $outer[0], $outer[1], Precedence::EQUALITY)
                || $tokens->is($outer[0], ord('?'))
                || $tokens->is($outer[1], ord('?'))
            ) {
                continue;
            }

            $replacement = self::replacement($tokens->all[$operator]->text, $tokens->all[$operand]->text, $yoda);
            if (null !== $replacement) {
                $rewritten[] = ['call' => $call, 'before' => $outer[0], 'operator' => $operator, 'operand' => $operand, 'replacement' => $replacement];
            }
        }

        return $rewritten;
    }

    /**
     * The comparison with `''` that means the same for a string, if any. A length
     * can be neither below 0 nor compared with 1 for anything but being empty or not.
     */
    private static function replacement(string $operator, string $operand, bool $yoda): ?string
    {
        // Reads every comparison as `strlen($a) <operator> <operand>`.
        if ($yoda) {
            $operator = strtr($operator, '<>', '><');
        }

        return match ($operand.$operator) {
            '0===', '0<=', '1<' => '===',
            '0!==', '0>', '1>=' => '!==',
            default => null,
        };
    }

    private static function isComparison(Tokens $tokens, ?int $index): bool
    {
        return (
            null !== $index
                && (
                    $tokens->is($index, T_IS_IDENTICAL, T_IS_NOT_IDENTICAL, T_IS_SMALLER_OR_EQUAL, T_IS_GREATER_OR_EQUAL)
                    || in_array($tokens->all[$index]->text, ['<', '>'], true)
                )
        );
    }

    /**
     * Whether the argument is more than a variable, a property or a call that stays one.
     *
     * @param array<int, true> $comparisons the name tokens of calls that become comparisons
     */
    private function keepsParentheses(Tokens $tokens, int $open, int $close, array $comparisons): bool
    {
        $first = (int) $tokens->next($open);
        if ($tokens->is($first, T_INT_CAST, T_BOOL_CAST, T_DOUBLE_CAST, T_STRING_CAST, T_ARRAY_CAST, T_OBJECT_CAST)) {
            $first = (int) $tokens->next($first);
        }

        for ($i = $first; $i < $close; ++$i) {
            if (isset($comparisons[$i])) {
                return true;
            }

            if ($tokens->is($i, T_VARIABLE, T_STRING, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT)) {
                continue;
            }

            if (!in_array($tokens->all[$i]->text, ['(', '[', '{'], true)) {
                return true;
            }

            $i = $tokens->blockEnd($i) ?? $close;
        }

        return false;
    }
}
