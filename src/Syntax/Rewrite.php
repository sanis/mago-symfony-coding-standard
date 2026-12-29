<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\PhpDoc\EmptyDocBlock;

/**
 * Changes to single tokens of a file, turned into the edits of one issue.
 *
 * Mago applies the edits of an issue all or none, and skips an issue whose edits
 * overlap another's. Text is never inserted between tokens, which would overlap
 * nothing: it joins the replacement of a token.
 */
final class Rewrite
{
    /** @var array<int, string> the new text by token index */
    private array $changes = [];

    public function __construct(
        private readonly Tokens $tokens,
    ) {
    }

    public function text(int $index): string
    {
        return $this->changes[$index] ?? $this->tokens->all[$index]->text;
    }

    public function replace(int $index, string $text): void
    {
        $this->changes[$index] = $text;
    }

    public function delete(int ...$indexes): void
    {
        foreach ($indexes as $index) {
            $this->replace($index, '');
        }
    }

    public function prepend(int $index, string $text): void
    {
        $this->replace($index, $text.$this->text($index));
    }

    public function append(int $index, string $text): void
    {
        $this->replace($index, $this->text($index).$text);
    }

    public function deleteWhitespaceBefore(int $index): void
    {
        $this->deleteWhitespace($index, -1);
    }

    public function deleteWhitespaceAfter(int $index): void
    {
        $this->deleteWhitespace($index, 1);
    }

    /** @return list<TextEdit> */
    public function edits(?SourceFile $file = null): array
    {
        ksort($this->changes);

        $edits = [];
        $indexes = array_keys($this->changes);
        for ($i = 0, $count = count($indexes); $i < $count; ++$i) {
            $first = $last = $indexes[$i];
            $text = $this->changes[$first];
            while (($indexes[$i + 1] ?? null) === $last + 1) {
                $last = $indexes[++$i];
                $text .= $this->changes[$last];
            }

            $start = $this->tokens->all[$first]->pos;
            $end = $this->tokens->all[$last]->pos + strlen($this->tokens->all[$last]->text);
            if (null !== $file && $first === $last && $this->tokens->is($first, T_DOC_COMMENT)) {
                [$start, $end, $text] = EmptyDocBlock::cleanup($file, $this->tokens, $first, $text);
            }

            $edits[] = TextEdit::replace(new Span($start, $end), $this->apart($first, $last, $text));
        }

        return $edits;
    }

    /** As PHP-CS-Fixer, which keeps the line break that ends a `//` comment. */
    private function deleteWhitespace(int $index, int $direction): void
    {
        for ($i = $index + $direction; isset($this->tokens->all[$i]); $i += $direction) {
            if ('' !== $this->text($i)) {
                break;
            }
        }

        if (!$this->tokens->is($i, T_WHITESPACE)) {
            return;
        }

        $comment = $this->tokens->all[$i - 1] ?? null;
        if (null !== $comment && $comment->is([T_COMMENT, T_DOC_COMMENT]) && !str_starts_with($comment->text, '/*')) {
            preg_match('/^\R?/', $this->text($i), $break);
            $this->replace($i, $break[0] ?? '');

            return;
        }

        $this->delete($i);
    }

    /**
     * Adds a space where removing tokens would join two into one, as in `return!$a`
     * or `1 .$b`. It looks past a `)` before a removed one, which another issue may
     * remove in the same pass.
     */
    private function apart(int $first, int $last, string $text): string
    {
        $previous = $first - 1;
        if (')' === $this->tokens->all[$last]->text && ')' === ($this->tokens->all[$previous]->text ?? null)) {
            while (in_array($this->tokens->all[$previous]->text ?? null, [')', ','], true) || $this->tokens->is($previous, T_WHITESPACE)) {
                --$previous;
            }
        }

        $before = $this->tokens->all[$previous] ?? null;
        $after = $this->tokens->all[$last + 1] ?? null;
        $left = $before->text ?? '';
        $right = $after->text ?? '';
        $word = '/^[A-Za-z0-9_\x80-\xff]/';

        $joins =
            '' === $text
            && (
                in_array($left, ['+', '-', '/'], true)
                && str_starts_with($right, $left)
                || '.' === $right
                && true === $before?->is([T_LNUMBER, T_DNUMBER])
                || '.' === $left
                && true === $after?->is([T_LNUMBER, T_DNUMBER])
            );
        if ($joins || 1 === preg_match($word, substr($left, -1)) && 1 === preg_match($word, '' === $text ? $right : $text)) {
            $text = ' '.$text;
        }

        if ('' !== trim($text) && 1 === preg_match($word, substr($text, -1)) && 1 === preg_match($word, $right)) {
            $text .= ' ';
        }

        return $text;
    }
}
