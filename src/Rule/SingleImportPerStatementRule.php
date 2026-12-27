<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Imports\AbstractImportRule;
use Sanis\MagoSymfony\Imports\Buffer;
use Sanis\MagoSymfony\Imports\Imports;
use Sanis\MagoSymfony\Rewrite\Token;

/**
 * PHP-CS-Fixer `single_import_per_statement`: lists and groups of imports
 * become one `use` statement each.
 *
 * Ported from `SingleImportPerStatementFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class SingleImportPerStatementRule extends AbstractImportRule
{
    protected function fixerName(): string
    {
        return 'single_import_per_statement';
    }

    protected function name(): string
    {
        return 'Single import per statement';
    }

    protected function message(): string
    {
        return 'Import each name with a `use` statement of its own.';
    }

    protected function keepsImports(): bool
    {
        return true;
    }

    protected function apply(Buffer $tokens): void
    {
        foreach (array_reverse(Imports::indexes($tokens)) as $index) {
            $end = $tokens->nextOf($index, ';', T_CLOSE_TAG);
            if (null === $end) {
                continue;
            }

            if ($tokens->hasRole($tokens->previous($end), 'group-close')) {
                $this->splitGroup($tokens, $index, $end);
            } else {
                $this->splitList($tokens, $index, $end);
            }
        }
    }

    private function splitGroup(Buffer $tokens, int $index, int $end): void
    {
        $prefix = '';
        $comment = '';
        $lineComment = false;
        for ($i = $index + 1; $i < $end && !$tokens->hasRole($i, 'group-open'); ++$i) {
            if ($tokens->isComment($i)) {
                $comment .= $tokens->text($i);
                $lineComment = $lineComment || !str_starts_with($tokens->text($i), '/*');
                if (!$tokens->isWhitespace($i - 1) && !$tokens->isWhitespace($i + 1)) {
                    $prefix .= ' ';
                }
            } else {
                $prefix .= $tokens->isWhitespace($i) ? ' ' : $tokens->text($i);
            }
        }

        $prefix = rtrim($prefix);
        $open = $i;
        $close = $tokens->blockEnd($open);
        if ($open === $end || $close > $end) {
            return;
        }

        $statements = [];
        $statement = $prefix;
        for ($i = $open + 1; $i <= $close; ++$i) {
            if (',' === $tokens->text($i) && $tokens->hasRole($tokens->next($i), 'group-close')) {
                continue;
            }

            if (',' === $tokens->text($i) || $tokens->hasRole($i, 'group-close')) {
                $statements[] = 'use'.$statement.';';
                $statement = $prefix;

                continue;
            }

            if ($tokens->isWhitespace($i)) {
                $whitespace = $tokens->text($i);
                $next = $tokens->next($i);
                if ($tokens->is($next, T_AS)) {
                    $statement .= ' as ';
                    $i += 2;
                } elseif ($tokens->hasRole($next, 'function-import')) {
                    $statement = ' function'.$statement;
                    $i += 2;
                } elseif ($tokens->hasRole($next, 'const-import')) {
                    $statement = ' const'.$statement;
                    $i += 2;
                }

                if ('' === trim($whitespace, " \t") || !str_starts_with($tokens->text($i - 1), '//')) {
                    continue;
                }
            }

            $statement .= $tokens->text($i);
        }

        if ('' !== $comment && [] !== $statements) {
            $following = ';' === $tokens->text($end) ? $tokens->next($end) : null;
            if (
                $lineComment
                && 1 === count($statements)
                && null !== $following
                && !$tokens->is($following, T_CLOSE_TAG)
                && !str_contains($tokens->partialCode($end + 1, $following - 1), "\n")
            ) {
                return;
            }

            $statements[0] .= ' '.$comment;
        }

        for ($i = $index; $i <= $close; ++$i) {
            $tokens->clear($i);
        }

        if (';' === $tokens->text($end)) {
            $tokens->clear($end);
        }

        $tokens->insert($index, new Token(T_STRING, implode(Buffer::LINE_ENDING, $statements)));
    }

    private function splitList(Buffer $tokens, int $index, int $end): void
    {
        $next = $tokens->next($index);
        $keyword = match (true) {
            $tokens->hasRole($next, 'function-import') => 'function',
            $tokens->hasRole($next, 'const-import') => 'const',
            default => null,
        };

        for ($i = $end - 1; $i > $index; --$i) {
            if (',' !== $tokens->text($i)) {
                continue;
            }

            $tokens->set($i, ';', ord(';'));
            $i = (int) $tokens->next($i);

            $added = [new Token(T_USE, 'use'), new Token(T_WHITESPACE, ' ')];
            if (null !== $keyword) {
                array_push($added, new Token(T_STRING, $keyword), new Token(T_WHITESPACE, ' '));
            }

            $tokens->insert($i, ...$added);

            $break = Buffer::LINE_ENDING.$this->indent($tokens, $index);
            if ($tokens->isWhitespace($i - 1)) {
                $tokens->set($i - 1, $break, T_WHITESPACE);
            } elseif (!str_contains($tokens->text($i - 1), "\n")) {
                $tokens->insert($i, new Token(T_WHITESPACE, $break));
            }
        }
    }

    private function indent(Buffer $tokens, int $index): string
    {
        while (true) {
            $whitespace = $tokens->previousOf($index, T_WHITESPACE);
            if (null === $whitespace) {
                return '';
            }

            $text = $tokens->text($whitespace);
            $before = $tokens->token($whitespace - 1);
            if (str_contains($text, "\n") || in_array($before->id, [T_OPEN_TAG, T_COMMENT], true) && str_ends_with($before->text, "\n")) {
                $lines = explode("\n", $text);

                return (string) end($lines);
            }

            $index = $whitespace;
        }
    }
}
