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
    public const COMPOUND_ASSIGNMENTS = [T_PLUS_EQUAL, T_MINUS_EQUAL, T_MUL_EQUAL, T_DIV_EQUAL, T_MOD_EQUAL, T_POW_EQUAL, T_CONCAT_EQUAL, T_AND_EQUAL, T_OR_EQUAL, T_XOR_EQUAL, T_SL_EQUAL, T_SR_EQUAL, T_COALESCE_EQUAL];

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

    public function nextOf(int $index, string $text): ?int
    {
        for ($i = $index + 1, $count = count($this->all); $i < $count; ++$i) {
            if (ord($text) === $this->all[$i]->id) {
                return $i;
            }
        }

        return null;
    }

    /** The index of the bracket opening the `)`, `]` or `}` at `$close`. */
    public function blockStart(int $close): ?int
    {
        $depth = 0;
        [$closing, $openings] = match ($this->all[$close]->text) {
            ')' => [ord(')'), [ord('(')]],
            ']' => [ord(']'), [ord('['), T_ATTRIBUTE]],
            default => [ord('}'), [ord('{'), T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES]],
        };

        for ($i = $close; $i >= 0; --$i) {
            $token = $this->all[$i];
            if ($token->id === $closing) {
                ++$depth;
            } elseif ($token->is($openings) && --$depth === 0) {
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
