<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;

/**
 * PHP-CS-Fixer `single_line_throw`.
 *
 * Ported from `SingleLineThrowFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class SingleLineThrowRule extends AbstractCodeRule
{
    /** The `print-width` of `config/mago.toml`. */
    private const PRINT_WIDTH = 1000;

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
            $unanswered = 0;
            while (null !== $end && !$code->is($end, ')', ']', ',', ';', T_CLOSE_TAG)) {
                if ($code->is($end, '?')) {
                    ++$unanswered;
                } elseif ($code->is($end, ':') && --$unanswered < 0) {
                    break;
                }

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
            if (
                $this->canJoin($code, $index, $last)
                && !$this->stopsInsideTernary($code, $index, $end)
                && !$this->formatterSplits($code, $index, $last)
                && !$this->splitsAtMix($code, $index, $last)
                && !$this->exceedsPrintWidth($code, $index, $end)
            ) {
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

    /** Whether the walk ended on a brace the formatter breaks a ternary at. */
    private function stopsInsideTernary(Code $code, int $start, int $end): bool
    {
        if ('{' !== $code->token($end)->text) {
            return false;
        }

        $unanswered = 0;
        $long = false;
        for ($i = $start; $i < $end; ++$i) {
            if ($code->isBlockStart($i)) {
                $i = $code->blockEnd($i);
            } elseif ($code->is($i, '?')) {
                ++$unanswered;
                $long = $long || !$code->is($code->next($i), ':');
            } elseif ($code->is($i, ':')) {
                --$unanswered;
            } elseif ($long && $code->is($i, T_FUNCTION, T_MATCH)) {
                return true;
            }
        }

        return $unanswered > 0;
    }

    /** Whether `mago format` would break the joined lines again. */
    private function formatterSplits(Code $code, int $start, int $end): bool
    {
        $open = [$start];
        for ($i = $start; $i < $end; ++$i) {
            $token = $code->token($i);
            if ($code->isBlockStart($i)) {
                $open[] = $i;
                if ('{' === $token->text && 'dynamic' !== $token->role && '' !== trim($code->partialCode($i + 1, $code->blockEnd($i) - 1))) {
                    return true;
                }
            } elseif ($code->isBlockEnd($i)) {
                array_pop($open);
            }

            if ($code->is($i, T_ATTRIBUTE) && $this->splitsAtAttribute($code, $i)) {
                return true;
            }

            if ($code->isComment($i) && $this->splitsAtComment($code, $i, $open[count($open) - 1])) {
                return true;
            }
        }

        return false;
    }

    /** Whether `mago format` would break a `throw` that mixes these parts again. */
    private function splitsAtMix(Code $code, int $start, int $end): bool
    {
        $strings = 0;
        $items = 0;
        $unanswered = 0;
        $ternary = false;
        for ($i = $start; $i <= $end; ++$i) {
            $literalEnd = $this->literalEnd($code, $i);
            if (($literalEnd > $i || $code->is($i, T_CONSTANT_ENCAPSED_STRING)) && str_contains($code->partialCode($i, $literalEnd), "\n")) {
                if ($unanswered > 0) {
                    return true;
                }

                ++$strings;
            } elseif ($code->is($i, '?')) {
                ++$unanswered;
            } elseif ($code->is($i, ':') && 'type' !== $code->token($i)->role) {
                --$unanswered;
                $ternary = true;
            } elseif (
                $code->is($i, T_DOUBLE_ARROW, T_FN, T_FUNCTION, T_CLASS)
                && !$code->is($code->previous($i), T_DOUBLE_COLON)
                && !$code->is($code->next($i), ':')
            ) {
                $items += $code->is($i, T_FN) ? -1 : 1;
            }

            $i = $literalEnd;
        }

        return $strings > 0 && ($strings + $items) > 1 || $ternary && $items > 1;
    }

    /** The closing token of an interpolated string or heredoc, otherwise `$start`. */
    private function literalEnd(Code $code, int $start): int
    {
        $close = match ($code->token($start)->id) {
            ord('"') => '"',
            T_START_HEREDOC => T_END_HEREDOC,
            default => null,
        };
        if (null === $close) {
            return $start;
        }

        for ($end = $start + 1; !$code->is($end, $close); ++$end) {
            if ($code->isBlockStart($end)) {
                $end = $code->blockEnd($end);
            }
        }

        return $end;
    }

    private function splitsAtAttribute(Code $code, int $attribute): bool
    {
        $marked = $code->next($code->blockEnd($attribute));
        if ($code->is($marked, T_STATIC, T_READONLY)) {
            $marked = $code->next((int) $marked);
        }

        return $code->is($marked, T_FUNCTION, T_CLASS, T_ATTRIBUTE);
    }

    /** @param int $open the nearest bracket around the comment, or the `throw` */
    private function splitsAtComment(Code $code, int $comment, int $open): bool
    {
        $token = $code->token($comment);
        $previous = $code->token((int) $code->previous($comment))->text;
        $next = $code->token((int) $code->next($comment))->text;
        $before = $code->previous($open);

        if (in_array($previous, [',', '('], true) && in_array($next, [')', ']'], true)) {
            return true;
        }

        if (
            (
                ',' === $previous
                || ',' === $next
            )
            && (
                'array' === $code->token($open)->role
                || $code->is($before, T_ARRAY)
            )
        ) {
            return true;
        }

        if (
            '(' === $code->token($open)->text
            && $comment === ($open + 2)
            && $code->is($open + 1, T_WHITESPACE)
            && !str_contains($code->token($open + 1)->text, "\n")
            && (
                $code->is($before, T_STRING, T_VARIABLE, T_STATIC, T_CLASS, T_EXIT)
                || in_array($code->token((int) $before)->text, [')', ']', '}'], true)
            )
        ) {
            return true;
        }

        return T_DOC_COMMENT === $token->id && ',' !== $previous && str_contains($token->text, "\n");
    }

    /** Whether the line with the joined `throw` would be wider than the formatter allows. */
    private function exceedsPrintWidth(Code $code, int $start, int $end): bool
    {
        $line = '';
        for ($i = $start - 1; $i >= 0 && !str_contains($line, "\n"); --$i) {
            $line = $code->token($i)->text.$line;
        }

        $line = (string) preg_replace('/^.*\n/s', '', $line);

        $last = (int) $code->previous($end);
        for ($i = $start; $i <= $last; ++$i) {
            $line .= $this->joinedText($code, $i);
            if ($this->isLineComment($code, $i)) {
                $line .= ' ';
                ++$i;
            }
        }

        for ($i = $last + 1, $count = $code->count(); $i < $count; ++$i) {
            $text = $code->token($i)->text;
            if ($i <= $end || !$code->isComment($i)) {
                $line .= $code->is($i, T_WHITESPACE) ? (string) preg_replace('/\s*\R\s*/', '', $text) : $text;
            }

            if ($i >= $end && str_contains($text, "\n")) {
                break;
            }
        }

        foreach (explode("\n", $line) as $part) {
            if (mb_strwidth(rtrim($part), 'UTF-8') > self::PRINT_WIDTH) {
                return true;
            }
        }

        return false;
    }

    private function join(Code $code, int $start, int $end): void
    {
        for ($index = $start; $index < $end; ++$index) {
            $token = $code->token($index);
            $lineComment = $this->isLineComment($code, $index);
            $joined = $this->joinedText($code, $index);
            if ($joined !== $token->text) {
                $code->set($index, $joined, '' === $joined ? 0 : $token->id);
            }

            if ($lineComment) {
                $code->clear($index + 1);
            }
        }
    }

    private function isLineComment(Code $code, int $index): bool
    {
        $text = $code->token($index)->text;

        return $code->is($index, T_COMMENT) && (str_starts_with($text, '//') || str_starts_with($text, '#'));
    }

    /** What joining the lines makes of the token at `$index`. */
    private function joinedText(Code $code, int $index): string
    {
        $text = $code->token($index)->text;
        if ($this->isLineComment($code, $index)) {
            return '/*'.substr($text, str_starts_with($text, '#') ? 1 : 2).' */';
        }

        if ($code->is($index, T_COMMENT)) {
            return (string) preg_replace('/\R/', ' ', $text);
        }

        if (!$code->is($index, T_WHITESPACE) || 1 !== preg_match('/\R/', $text)) {
            return $text;
        }

        $previous = (int) $code->previousNonEmpty($index);
        $next = (int) $code->nextNonEmpty($index);

        return $code->is($previous, '[', '(', T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)
        || $code->is($next, '(', ')', ']', ',', ';', T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)
        && !$code->is($previous, T_FUNCTION)
            ? ''
            : ' ';
    }
}
