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

    /** Whether the code parses. */
    public readonly bool $parses;

    public function __construct(string $code)
    {
        $parses = true;
        try {
            $tokens = \PhpToken::tokenize($code, \TOKEN_PARSE);
        } catch (\CompileError) {
            $tokens = \PhpToken::tokenize($code);
            $parses = false;
        }

        $this->parses = $parses;

        $this->all = array_values($tokens);
    }

    public function is(?int $index, int|string ...$kinds): bool
    {
        return null !== $index && isset($this->all[$index]) && $this->all[$index]->is($kinds);
    }

    /** PHP alone, but for a `#!` line. */
    public function monolithicPhpOpening(): ?int
    {
        $open = null;
        foreach ($this->all as $index => $token) {
            if ($token->is(T_OPEN_TAG)) {
                if (null !== $open) {
                    return null;
                }

                $open = $index;
            } elseif ($token->is(T_OPEN_TAG_WITH_ECHO)) {
                return null;
            }

            if ($token->is(T_INLINE_HTML) && (0 !== $index || 1 !== preg_match('/^#!.+$/', $token->text))) {
                return null;
            }
        }

        return $open;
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

    /** Whether the `{` at `$open` and its `}` are those of a dynamic name or a group import to PHP-CS-Fixer. */
    public function isNameBrace(int $open): bool
    {
        $before = $this->previous($open);
        if ($this->is($open - 1, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR) || $this->is($before, ord('$'), T_NS_SEPARATOR)) {
            return true;
        }

        return $this->is($before, T_DOUBLE_COLON) && $this->is($this->next((int) $this->blockEnd($open)), ord(';'), T_CLOSE_TAG, T_DOUBLE_COLON);
    }

    /** Whether the `(` at `$open` is one around `new`, a token of its own kind to PHP-CS-Fixer. */
    public function isInstantiationParenthesis(int $open): bool
    {
        return (
            $this->is($this->next($open), T_NEW)
                && !$this->is($this->previous($open), ord(')'), ord(']'), T_ARRAY, T_CLASS, T_ELSEIF, T_FOR, T_FOREACH, T_IF, T_STATIC, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE, T_SWITCH, T_VARIABLE, T_WHILE)
        );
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
            } elseif ($token->is($openings) && 0 === --$depth) {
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
            } elseif ($token->id === $closing && 0 === --$depth) {
                return $i;
            }
        }

        return null;
    }
}
