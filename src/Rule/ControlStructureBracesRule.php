<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\AbstractCodeRule;
use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rewrite\Token;
use Sanis\MagoSymfony\Rewrite\Unfixable;

/**
 * PHP-CS-Fixer `control_structure_braces`, with the block ends of its `AlternativeSyntaxAnalyzer`.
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

    private const ALTERNATIVE_ENDS = [
        T_IF => [T_ENDIF, T_ELSE, T_ELSEIF],
        T_ELSE => [T_ENDIF],
        T_ELSEIF => [T_ENDIF, T_ELSE, T_ELSEIF],
        T_FOR => [T_ENDFOR],
        T_FOREACH => [T_ENDFOREACH],
        T_WHILE => [T_ENDWHILE],
        T_SWITCH => [T_ENDSWITCH],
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

            $parenthesisEnd = $this->parenthesisEnd($code, $index);
            $body = $code->next($parenthesisEnd);
            if (null === $body || $code->is($body, ';', '{', ':', T_CLOSE_TAG)) {
                continue;
            }

            $end = null;
            if ($code->is($body, T_IF, T_FOR, T_FOREACH, T_SWITCH, T_WHILE)) {
                $conditionEnd = $code->blockEnd((int) $code->next($body));
                if ($code->is($code->next($conditionEnd), ':')) {
                    $end = $this->alternativeEnd($code, $body);
                    $semicolon = $code->next($end);
                    if ($code->is($semicolon, ';')) {
                        $end = (int) $semicolon;
                    }
                }
            }

            $end ??= $this->statementEnd($code, $parenthesisEnd);
            if (null === $end) {
                continue;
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

    /**
     * @return int|null null where the statement holds a label without braces:
     *                  a label is a whole statement, so what follows it always
     *                  runs and belongs to no body. PHP-CS-Fixer misses this.
     */
    private function statementEnd(Code $code, int $parenthesisEnd): ?int
    {
        $next = $code->next($parenthesisEnd);
        if (null === $next) {
            return $parenthesisEnd;
        }

        if ($code->is($next, '{')) {
            return $code->blockEnd($next);
        }

        if ($code->is($next, T_STRING) && ':' === $code->token((int) $code->next($next))->text) {
            return null;
        }

        if ($code->is($next, ...self::CONTROL)) {
            $end = $this->statementEnd($code, $this->parenthesisEnd($code, $next));
            [$continuations, $last] = match ($code->token($next)->id) {
                T_IF => [[T_ELSE, T_ELSEIF], [T_ELSE]],
                T_DO => [[T_WHILE], []],
                T_TRY => [[T_CATCH, T_FINALLY], [T_FINALLY]],
                default => [[], []],
            };

            while (null !== $end && [] !== $continuations) {
                $continuation = $code->next($end);
                if (null === $continuation || !$code->is($continuation, ...$continuations)) {
                    break;
                }

                $end = $this->statementEnd($code, $this->parenthesisEnd($code, $continuation));
                if ([] !== $last && $code->is($continuation, ...$last)) {
                    break;
                }
            }

            return $end;
        }

        for ($index = $parenthesisEnd + 1; $index < $code->count(); ++$index) {
            // Over the blocks of the statement, such as a closure's.
            if ($code->is($index, '{')) {
                $index = $code->blockEnd($index);
            } elseif ($code->is($index, ';')) {
                return $index;
            } elseif ($code->is($index, T_CLOSE_TAG)) {
                return (int) $code->previousNonWhitespace($index);
            }
        }

        throw new Unfixable('A statement does not end.');
    }

    private function alternativeEnd(Code $code, int $index): int
    {
        $ends = self::ALTERNATIVE_ENDS[$code->token($index)->id] ?? throw new Unfixable('No alternative syntax.');
        $start = $code->token($index)->id;

        while (null !== ($index = $code->nextOf($index, $start, ...$ends))) {
            if ($code->is($index, ...$ends)) {
                return $index;
            }

            if ($this->startsAlternativeBlock($code, $index)) {
                $index = $this->alternativeEnd($code, $index);
            }
        }

        throw new Unfixable('A block does not end.');
    }

    private function startsAlternativeBlock(Code $code, int $index): bool
    {
        $next = (int) $code->next($index);
        if ($code->is($next, '(')) {
            $next = (int) $code->next($code->blockEnd($next));
        }

        return $code->is($next, ':');
    }
}
