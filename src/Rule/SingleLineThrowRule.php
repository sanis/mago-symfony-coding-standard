<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\AbstractCodeRule;
use Sanis\MagoSymfony\Rewrite\Code;

/**
 * PHP-CS-Fixer `single_line_throw`.
 *
 * Ported from `SingleLineThrowFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class SingleLineThrowRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'single_line_throw';
    }

    protected function name(): string
    {
        return 'Single line throw';
    }

    protected function message(): string
    {
        return 'Write a `throw` on one line.';
    }

    protected function apply(Code $code): void
    {
        for ($index = 0; $index < $code->count(); ++$index) {
            if (!$code->is($index, T_THROW)) {
                continue;
            }

            $end = $code->next($index);
            while (null !== $end && !$code->is($end, ')', ']', ',', ';', T_CLOSE_TAG)) {
                if ($code->isBlockStart($end)) {
                    if (
                        '{' === $code->token($end)->text
                        && !$code->is($code->previous($end), T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)
                    ) {
                        break;
                    }

                    $end = $code->blockEnd($end);
                } elseif ($code->isBlockEnd($end)) {
                    break;
                }

                $end = $code->next($end);
            }

            if (null === $end) {
                continue;
            }

            $last = (int) $code->previous($end);
            if ($this->canJoin($code, $index, $last) && !$this->formatterSplits($code, $index, $last)) {
                $code->change($index);
                $this->join($code, $index, $last);
            }
        }
    }

    /** A line comment holding `*\/` cannot be turned into a block comment. */
    private function canJoin(Code $code, int $start, int $end): bool
    {
        for ($i = $start; $i < $end; ++$i) {
            $text = $code->token($i)->text;
            if ($code->is($i, T_COMMENT) && !str_starts_with($text, '/*') && str_contains($text, '*/')) {
                return false;
            }
        }

        return true;
    }

    /** Whether `mago format` would break the joined lines again. */
    private function formatterSplits(Code $code, int $start, int $end): bool
    {
        for ($i = $start; $i < $end; ++$i) {
            $token = $code->token($i);
            if (
                '{' === $token->text
                && $code->isBlockStart($i)
                && 'dynamic' !== $token->role
                && '' !== trim($code->text($i + 1, $code->blockEnd($i) - 1))
            ) {
                return true;
            }

            if (
                $code->isComment($i)
                && in_array($code->token((int) $code->previous($i))->text, [',', '('], true)
                && in_array($code->token((int) $code->next($i))->text, [')', ']'], true)
            ) {
                return true;
            }
        }

        return false;
    }

    private function join(Code $code, int $start, int $end): void
    {
        for ($index = $start; $index < $end; ++$index) {
            $text = $code->token($index)->text;

            if ($code->is($index, T_COMMENT)) {
                if (str_starts_with($text, '//') || str_starts_with($text, '#')) {
                    $code->set($index, '/*'.substr($text, str_starts_with($text, '#') ? 1 : 2).' */', T_COMMENT);
                    $code->clear($index + 1);
                } elseif (1 === preg_match('/\R/', $text)) {
                    $code->set($index, (string) preg_replace('/\R/', ' ', $text), T_COMMENT);
                }

                continue;
            }

            if (!$code->is($index, T_WHITESPACE) || 1 !== preg_match('/\R/', $text)) {
                continue;
            }

            $previous = (int) $code->previousNonEmpty($index);
            $next = (int) $code->nextNonEmpty($index);
            if (
                $code->is($previous, '[', '(', T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)
                || $code->is($next, '(', ')', ']', ',', ';', T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)
                && !$code->is($previous, T_FUNCTION)
            ) {
                $code->clear($index);
            } else {
                $code->set($index, ' ', T_WHITESPACE);
            }
        }
    }
}
