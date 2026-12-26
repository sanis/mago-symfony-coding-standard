<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/**
 * PHP's own tokens of one source file, with the few lookups the rules need.
 *
 * Mago's syntax tree is the first choice for a rule. Tokens serve rules that
 * port a PHP-CS-Fixer fixer whose behaviour is defined token by token.
 */
final class Tokens
{
    /** @var list<\PhpToken> */
    public readonly array $all;

    public function __construct(string $code)
    {
        try {
            $tokens = \PhpToken::tokenize($code, \TOKEN_PARSE);
        } catch (\CompileError) {
            $tokens = \PhpToken::tokenize($code);
        }

        $this->all = array_values($tokens);
    }

    public function is(?int $index, int|string ...$kinds): bool
    {
        return null !== $index && isset($this->all[$index]) && $this->all[$index]->is($kinds);
    }

    /** The next token that is neither whitespace nor a comment. */
    public function next(int $index): ?int
    {
        for ($i = $index + 1, $count = count($this->all); $i < $count; ++$i) {
            if (!$this->all[$i]->isIgnorable()) {
                return $i;
            }
        }

        return null;
    }

    /** The previous token that is neither whitespace nor a comment. */
    public function previous(int $index): ?int
    {
        for ($i = $index - 1; $i >= 0; --$i) {
            if (!$this->all[$i]->isIgnorable()) {
                return $i;
            }
        }

        return null;
    }

    /** The last of the comments that follow `$index` on its line, or `$index` itself. */
    public function lineEnd(int $index): int
    {
        $end = $index + 1;
        while ($this->is($end, T_COMMENT, T_DOC_COMMENT) || $this->is($end, T_WHITESPACE) && '' === trim($this->all[$end]->text, " \t")) {
            ++$end;
        }

        return $this->is($end - 1, T_WHITESPACE) ? $end - 2 : $end - 1;
    }

    public function nextOf(int $index, string $text): ?int
    {
        for ($i = $index + 1, $count = count($this->all); $i < $count; ++$i) {
            if (ord($text) === $this->all[$i]->id) {
                return $i;
            }
        }

        return null;
    }

    /** The index of the bracket closing the `(`, `[`, `{` or `#[` at `$open`. */
    public function blockEnd(int $open): ?int
    {
        $depth = 0;
        [$closing, $openings] = match ($this->all[$open]->text) {
            '(' => [ord(')'), [ord('(')]],
            '[', '#[' => [ord(']'), [ord('['), T_ATTRIBUTE]],
            default => [ord('}'), [ord('{'), T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES]],
        };

        for ($i = $open, $count = count($this->all); $i < $count; ++$i) {
            $token = $this->all[$i];
            if ($token->is($openings)) {
                ++$depth;
            } elseif ($token->id === $closing && --$depth === 0) {
                return $i;
            }
        }

        return null;
    }
}
