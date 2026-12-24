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
        $this->all = array_values(\PhpToken::tokenize($code));
    }

    public function get(int $index): ?\PhpToken
    {
        return $this->all[$index] ?? null;
    }

    public function is(?int $index, int|string ...$kinds): bool
    {
        return $index !== null && isset($this->all[$index]) && $this->all[$index]->is($kinds);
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

    public function nextOf(int $index, string $text): ?int
    {
        for ($i = $index + 1, $count = count($this->all); $i < $count; ++$i) {
            if ($this->all[$i]->text === $text) {
                return $i;
            }
        }

        return null;
    }

    /** The index of the bracket closing the `(`, `[`, `{` or `#[` at `$open`. */
    public function blockEnd(int $open): ?int
    {
        $depth = 0;
        $closing = match ($this->all[$open]->text) {
            '(' => ')',
            '[', '#[' => ']',
            default => '}',
        };
        $openings = match ($closing) {
            ')' => ['('],
            ']' => ['[', '#['],
            '}' => ['{', '${'],
        };

        for ($i = $open, $count = count($this->all); $i < $count; ++$i) {
            $token = $this->all[$i];
            if (in_array($token->text, $openings, true)) {
                ++$depth;
            } elseif ($token->text === $closing && --$depth === 0) {
                return $i;
            }
        }

        return null;
    }
}
