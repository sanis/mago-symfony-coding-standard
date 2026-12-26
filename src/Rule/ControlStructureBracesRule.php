<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\AbstractCodeRule;
use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rewrite\Statement;
use Sanis\MagoSymfony\Rewrite\Token;

/**
 * PHP-CS-Fixer `control_structure_braces`.
 *
 * Ported from `ControlStructureBracesFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class ControlStructureBracesRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'control_structure_braces';
    }

    protected function name(): string
    {
        return 'Control structure braces';
    }

    protected function message(): string
    {
        return 'Enclose the body of a control structure in braces.';
    }

    private const CONTROL = [
        T_DECLARE,
        T_DO,
        T_ELSE,
        T_ELSEIF,
        T_FINALLY,
        T_FOR,
        T_FOREACH,
        T_IF,
        T_WHILE,
        T_TRY,
        T_CATCH,
        T_SWITCH,
    ];

    protected function apply(Code $code): void
    {
        for ($index = $code->count() - 1; $index >= 0; --$index) {
            if (!$code->is($index, ...self::CONTROL)) {
                continue;
            }

            if ($code->is($index, T_ELSE) && $code->is($code->next($index), T_IF)) {
                continue;
            }

            if ($code->is($index, T_DO, T_ELSE) && $code->is($code->next($index), '(')) {
                continue;
            }

            $parenthesisEnd = $this->parenthesisEnd($code, $index);
            $body = $code->next($parenthesisEnd);
            if (null === $body || $code->is($body, ';', '{', ':', T_CLOSE_TAG)) {
                continue;
            }

            $end = Statement::at($code, $body)?->end;
            if (null === $end) {
                continue;
            }

            if ($code->is($end, T_CLOSE_TAG)) {
                $end = (int) $code->previousNonWhitespace($end);
            }

            $closing = [Token::of(' ', T_WHITESPACE), Token::of('}')];
            if (!$code->is($end, ';', '}')) {
                array_unshift($closing, Token::of(';'));
            }

            $code->change($index);
            $code->insert($end + 1, ...$closing);
            $code->insert($parenthesisEnd + 1, Token::of(' ', T_WHITESPACE), Token::of('{'));
        }
    }

    private function parenthesisEnd(Code $code, int $index): int
    {
        $open = $code->next($index);

        return null !== $open && $code->is($open, '(') ? $code->blockEnd($open) : $index;
    }
}
