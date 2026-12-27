<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\AbstractCodeRule;
use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rewrite\Statement;
use Sanis\MagoSymfony\Rewrite\Token;

/**
 * PHP-CS-Fixer `no_break_comment` with its default `comment_text`.
 *
 * Ported from `NoBreakCommentFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoBreakCommentRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'no_break_comment';
    }

    protected function name(): string
    {
        return 'No break comment';
    }

    protected function message(): string
    {
        return 'Say `// no break` where a case falls through, and nowhere else.';
    }

    private const TEXT = 'no break';

    private const STRUCTURES = [T_DO, T_FOR, T_FOREACH, T_IF, T_SWITCH, T_WHILE, T_CLASS, T_FUNCTION, T_MATCH];

    protected function apply(Code $code): void
    {
        $switches = false;
        for ($index = 0; $index < $code->count() && !$switches; ++$index) {
            $switches = $code->is($index, T_SWITCH);
        }

        if (!$switches) {
            return;
        }

        $enumCases = $this->enumCases($code);
        for ($index = $code->count() - 1; $index >= 0; --$index) {
            // Not the `default` of a `match`.
            if (
                $code->is($index, T_CASE)
                && !isset($enumCases[$index])
                || $code->is($index, T_DEFAULT)
                && !$code->is($code->next($index), T_DOUBLE_ARROW)
            ) {
                $colon = $this->labelEnd($code, $index);
                if (null !== $colon) {
                    $this->fixCase($code, $colon);
                }
            }
        }
    }

    /** @return array<int, true> */
    private function enumCases(Code $code): array
    {
        $cases = [];
        for ($index = 0; $index < $code->count(); ++$index) {
            if (!$code->is($index, T_ENUM)) {
                continue;
            }

            $open = (int) $code->nextOf($index, '{');
            for ($i = $open + 1, $close = $code->blockEnd($open); $i < $close; ++$i) {
                if ($code->isBlockStart($i)) {
                    $i = $code->blockEnd($i);
                } elseif ($code->is($i, T_CASE)) {
                    $cases[$i] = true;
                }
            }
        }

        return $cases;
    }

    private function labelEnd(Code $code, int $keyword): ?int
    {
        for ($i = $keyword + 1; $i < $code->count(); ++$i) {
            if ($code->is($i, ':', ';')) {
                return $i;
            }

            // The `:` of `?:` ends no label.
            if ($code->is($i, '?') && $code->is($code->next($i), ':')) {
                $i = (int) $code->next($i);

                continue;
            }

            if ($code->is($i, '?', T_FUNCTION, T_FN)) {
                return null;
            }

            if ($code->isBlockStart($i)) {
                $i = $code->blockEnd($i);
            }
        }

        return null;
    }

    private function fixCase(Code $code, int $case): void
    {
        $empty = true;
        $fallsThrough = true;
        $comment = null;

        for ($i = $case + 1; $i < $code->count(); ++$i) {
            if ($code->is($i, ...self::STRUCTURES) && !$code->is($code->previous($i), T_DOUBLE_COLON)) {
                $empty = false;
                $i = $this->structureEnd($code, $i);
                if (null === $i) {
                    return;
                }
            } elseif ($code->is($i, T_ENUM, T_INTERFACE, T_TRAIT)) {
                return;
            } elseif ($code->is($i, T_BREAK, T_CONTINUE, T_RETURN, T_GOTO)) {
                $fallsThrough = false;
            } elseif ($code->is($i, T_EXIT, T_THROW)) {
                $previous = $code->previous($i);
                if ($previous === $case || $code->is($previous, '{', ';', '}', T_OPEN_TAG)) {
                    $fallsThrough = false;
                } elseif ($code->is($i, T_EXIT)) {
                    return;
                }
            } elseif ($code->is($i, '}', T_ENDSWITCH)) {
                if (null !== $comment) {
                    $this->removeComment($code, $comment);
                }

                return;
            } elseif ($this->isNoBreakComment($code, $i)) {
                $comment = $i;
            } elseif ($code->is($i, T_CASE, T_DEFAULT)) {
                if ($empty || !$fallsThrough) {
                    if (null !== $comment) {
                        $this->removeComment($code, $comment);
                    }
                } elseif (null !== $comment && $code->previousNonWhitespace($i) === $comment) {
                    $this->keepComment($code, $comment);
                } else {
                    if (null !== $comment) {
                        $this->removeComment($code, $comment);
                    }

                    $this->insertComment($code, $i);
                }

                return;
            } elseif (!$code->is($i, T_COMMENT, T_WHITESPACE)) {
                $empty = false;
            }
        }
    }

    private function isNoBreakComment(Code $code, int $index): bool
    {
        return (
            $code->isComment($index)
                && 1 === preg_match(
                    '~^((//|#)\s*'.self::TEXT.'\s*)|(/\*\*?\s*'.self::TEXT.'(\s+.*)*\*/)$~i',
                    $code->token($index)->text,
                )
        );
    }

    private function keepComment(Code $code, int $comment): void
    {
        $code->change($comment);
        $token = $code->token($comment);
        $text = str_ireplace(self::TEXT, self::TEXT, $token->text);
        if ($text !== $token->text) {
            $code->set($comment, $text, $token->id);
        }

        $this->ensureNewLine($code, $comment);
    }

    private function insertComment(Code $code, int $case): void
    {
        $code->change($case);
        $position = $this->ensureNewLine($code, $case);
        $whitespace = $code->token($position);
        $newLines = substr_count($whitespace->text, "\n");

        if ($code->is($position, T_OPEN_TAG) && 1 === preg_match('/\R/', $whitespace->text)) {
            ++$newLines;
        } elseif ($code->is($position - 1, T_OPEN_TAG) && 1 === preg_match('/\R/', $code->token($position - 1)->text)) {
            ++$newLines;
            if (1 !== preg_match('/\R/', $whitespace->text)) {
                $code->set($position, "\n".$whitespace->text, $whitespace->id);
            }
        }

        // The comment goes before the blank lines.
        if ($newLines > 1 && 1 === preg_match('/^(.*?)(\R\h*)$/s', $code->token($position)->text, $matches)) {
            $indent = $this->indentAt($code, $position - 1);
            $code->set($position, $matches[1]."\n".$indent, $code->token($position)->id);
            $code->insert(++$position, Token::of($matches[2], T_WHITESPACE));
        }

        $code->insert($position, Token::of('// '.self::TEXT, T_COMMENT));
        $this->ensureNewLine($code, $position);
    }

    /** @return int the position of the whitespace or line break before `$position` */
    private function ensureNewLine(Code $code, int $position): int
    {
        $content = "\n".$this->indentAt($code, $position);
        $before = $code->token($position - 1);

        if (!$code->is($position - 1, T_WHITESPACE)) {
            if ($code->is($position - 1, T_OPEN_TAG)) {
                $content = (string) preg_replace('/\R/', '', $content);
                if (1 !== preg_match('/\R/', $before->text)) {
                    $code->set($position - 1, (string) preg_replace('/\s+$/', "\n", $before->text), T_OPEN_TAG);
                }
            }

            if ('' !== $content) {
                $code->insert($position, Token::of($content, T_WHITESPACE));

                return $position;
            }

            return $position - 1;
        }

        if ($code->is($position - 2, T_OPEN_TAG) && 1 === preg_match('/\R/', $code->token($position - 2)->text)) {
            $content = (string) preg_replace('/^\R/', '', $content);
        }

        if (1 !== preg_match('/\R/', $before->text)) {
            $code->set($position - 1, $content, T_WHITESPACE);
        }

        return $position - 1;
    }

    /** The indentation of the line `$index` is on. */
    private function indentAt(Code $code, int $index): string
    {
        while (null !== ($whitespace = $code->previousOf($index, T_WHITESPACE))) {
            $text = $code->token($whitespace)->text;
            $previous = $code->token($whitespace - 1);
            if (
                str_contains($text, "\n")
                || in_array($previous->id, [T_OPEN_TAG, T_COMMENT], true)
                && str_ends_with($previous->text, "\n")
            ) {
                $lines = explode("\n", $text);

                return $lines[count($lines) - 1];
            }

            $index = $whitespace;
        }

        return '';
    }

    private function removeComment(Code $code, int $comment): void
    {
        $code->change($comment);
        if ($code->is($code->previousNonWhitespace($comment), T_OPEN_TAG)) {
            [$whitespace, $pattern] = [$comment + 1, '/^\R\h*/'];
        } else {
            [$whitespace, $pattern] = [$comment - 1, '/\R\h*$/'];
        }

        if ($code->is($whitespace, T_WHITESPACE)) {
            $text = (string) preg_replace($pattern, '', $code->token($whitespace)->text);
            $code->set($whitespace, $text, '' === $text ? 0 : T_WHITESPACE);
        }

        $code->clearAndMergeWhitespace($comment);
    }

    private function structureEnd(Code $code, int $position): ?int
    {
        if ($code->is($position, T_MATCH)) {
            return $code->blockEnd((int) $code->next($code->blockEnd((int) $code->next($position))));
        }

        if (!$code->is($position, T_CLASS, T_FUNCTION)) {
            return Statement::at($code, $position)?->end;
        }

        $open = $code->is($position, T_CLASS) ? $code->next($position) : $code->nextOf($position, '(');
        if (null !== $open && $code->is($open, '(')) {
            $position = $code->blockEnd($open);
        }

        $body = $code->nextOf($position, '{');

        return null === $body ? null : $code->blockEnd($body);
    }
}
