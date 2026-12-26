<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\AbstractCodeRule;
use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rewrite\Token;

/**
 * PHP-CS-Fixer `empty_loop_condition` with its default `style: while`.
 *
 * Ported from `EmptyLoopConditionFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class EmptyLoopConditionRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'empty_loop_condition';
    }

    protected function name(): string
    {
        return 'Empty loop condition';
    }

    protected function message(): string
    {
        return 'Write a loop without a condition as `while (true)`.';
    }

    protected function apply(Code $code): void
    {
        for ($index = $code->count() - 1; $index > 0; --$index) {
            if (!$code->is($index, T_FOR, T_WHILE)) {
                continue;
            }

            $open = (int) $code->nextOf($index, '(');
            $end = $code->blockEnd($open);
            // `for (;;):` ends in `endfor`, which `while` cannot.
            if (
                $this->isForWithoutCondition($code, $index, $open, $end)
                && !$code->is($code->next($end), ':')
                && !$this->holdsLineComment($code, $index, $end)
            ) {
                $code->change($index);
                $this->clearAllButComments($code, $index, $end);
                $this->insertWhileTrue($code, $index);

                continue;
            }

            $do = $this->doOfEndlessWhile($code, $index, $open, $end);
            $semicolon = $code->next($end);
            if (null !== $do && $code->is($semicolon, ';') && !$this->holdsLineComment($code, $index, (int) $semicolon)) {
                $code->change($do);
                // Up to and including the `;`.
                $this->clearAllButComments($code, $index, (int) $semicolon);
                $code->clear($do);
                $this->insertWhileTrue($code, $do);
            }
        }
    }

    private function isForWithoutCondition(Code $code, int $index, int $open, int $end): bool
    {
        if (!$code->is($index, T_FOR)) {
            return false;
        }

        $first = $code->next($open);
        $second = null === $first ? null : $code->next($first);

        return $code->is($first, ';') && $code->is($second, ';') && $end === $code->next((int) $second);
    }

    private function doOfEndlessWhile(Code $code, int $index, int $open, int $end): ?int
    {
        $condition = $code->next($open);
        $close = $code->previous($index);
        if (
            !$code->is($index, T_WHILE)
            || null === $condition
            || 'true' !== $code->token($condition)->text
            || $end !== $code->next($condition)
            || null === $close
            || !$code->is($close, '}')
        ) {
            return null;
        }

        $do = $code->previous($code->blockStart($close));

        return $code->is($do, T_DO) ? $do : null;
    }

    private function holdsLineComment(Code $code, int $start, int $end): bool
    {
        for ($i = $start; $i <= $end; ++$i) {
            if ($code->isComment($i) && !str_starts_with($code->token($i)->text, '/*')) {
                return true;
            }
        }

        return false;
    }

    private function clearAllButComments(Code $code, int $start, int $end): void
    {
        for ($i = $start; $i <= $end; ++$i) {
            if (!$code->isComment($i)) {
                $code->clearAndMergeWhitespace($i);
            }
        }
    }

    private function insertWhileTrue(Code $code, int $index): void
    {
        $code->insert(
            $index,
            Token::of('while', T_WHILE),
            Token::of(' ', T_WHITESPACE),
            Token::of('('),
            Token::of('true', T_STRING),
            Token::of(')'),
        );
    }
}
