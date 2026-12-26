<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/**
 * What a docblock stands in front of.
 *
 * Ported from PHP-CS-Fixer's `Tokenizer\Analyzer\CommentsAnalyzer`
 * (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class Comments
{
    /** What always may have a docblock. By name, as older PHP versions lack some of these tokens. */
    private const STRUCTURAL = [
        'T_CLASS',
        'T_INTERFACE',
        'T_TRAIT',
        'T_ENUM',
        'T_PRIVATE',
        'T_PROTECTED',
        'T_PUBLIC',
        'T_VAR',
        'T_FINAL',
        'T_ABSTRACT',
        'T_READONLY',
        'T_PRIVATE_SET',
        'T_PROTECTED_SET',
        'T_PUBLIC_SET',
        'T_FUNCTION',
        'T_FN',
        'T_CONST',
        'T_NAMESPACE',
        'T_REQUIRE',
        'T_REQUIRE_ONCE',
        'T_INCLUDE',
        'T_INCLUDE_ONCE',
    ];

    private const ASSIGNMENTS = [
        '=',
        '+=',
        '-=',
        '*=',
        '/=',
        '%=',
        '**=',
        '&=',
        '|=',
        '^=',
        '<<=',
        '>>=',
        '??=',
        '.=',
    ];

    private readonly ClassBodies $classBodies;

    public function __construct(
        private readonly Tokens $tokens,
    ) {
        $this->classBodies = new ClassBodies($tokens);
    }

    /** Whether the comment is the first thing of the file, possibly after `declare`. */
    public function isHeader(int $index): bool
    {
        if (null === $this->tokens->next($index)) {
            return false;
        }

        $previous = $this->previousNonWhitespace($index);
        if ($this->textIs($previous, ';')) {
            $close = $this->tokens->previous((int) $previous);
            if (!$this->textIs($close, ')')) {
                return false;
            }

            $open = $this->blockStart((int) $close);
            $declare = null === $open ? null : $this->tokens->previous($open);
            if (!$this->tokens->is($declare, T_DECLARE)) {
                return false;
            }

            $previous = $this->previousNonWhitespace((int) $declare);
        }

        return $this->tokens->is($previous, T_OPEN_TAG);
    }

    /** Whether the comment documents something that may have a docblock. */
    public function isBeforeStructuralElement(int $index): bool
    {
        $next = $this->documented($index);
        if (null === $next || '}' === $this->tokens->all[$next]->text) {
            return false;
        }

        $token = $this->tokens->all[$next];
        $comment = $this->tokens->all[$index]->text;

        return match (true) {
            in_array($token->getTokenName(), self::STRUCTURAL, true) => true,
            $token->is(T_STRING) => in_array(strtolower($token->text), ['get', 'set'], true),
            $token->is(T_CASE) => $this->isEnumCase($next),
            $token->is(T_STATIC) => !$this->tokens->is($this->tokens->next($next), T_DOUBLE_COLON),
            $token->is([T_FOR, T_FOREACH, T_IF, T_SWITCH, T_WHILE]) => $this->namesVariableInCondition($next, $comment),
            $token->is(T_VARIABLE) => $this->isAssigned($next),
            $token->is([T_LIST, T_PRINT, T_ECHO]) => $this->namesVariable($next, $this->nextText($next, ')'), $comment),
            '[' === $token->text => $this->isDestructuring($next) && $this->namesVariable($next, $this->tokens->blockEnd($next), $comment),
            // A trait use.
            $token->is(T_USE) => $this->classBodies->isMember($next),
            default => false,
        };
    }

    /** The first token of what the comment stands in front of, past attributes and opening parentheses. */
    private function documented(int $index): ?int
    {
        $next = $this->tokens->next($index);
        while (null !== $next) {
            if ($this->tokens->is($next, T_ATTRIBUTE)) {
                $end = $this->tokens->blockEnd($next);
                $next = null === $end ? null : $this->tokens->next($end);
            } elseif ('(' === $this->tokens->all[$next]->text) {
                $next = $this->tokens->next($next);
            } else {
                break;
            }
        }

        return $next;
    }

    private function isEnumCase(int $index): bool
    {
        for ($i = $index - 1; $i >= 0; --$i) {
            if ($this->tokens->is($i, T_SWITCH)) {
                return false;
            }

            if ($this->tokens->all[$i]->getTokenName() === 'T_ENUM') {
                return true;
            }
        }

        return false;
    }

    private function isAssigned(int $variable): bool
    {
        $next = $this->tokens->next($variable);

        return null !== $next && in_array($this->tokens->all[$next]->text, self::ASSIGNMENTS, true);
    }

    private function namesVariableInCondition(int $keyword, string $comment): bool
    {
        $open = $this->tokens->next($keyword);

        return null !== $open && $this->namesVariable($open, $this->tokens->blockEnd($open), $comment);
    }

    /** Whether the comment names one of the variables between two tokens. */
    private function namesVariable(int $from, ?int $to, string $comment): bool
    {
        for ($i = $from + 1; null !== $to && $i < $to; ++$i) {
            $token = $this->tokens->all[$i];
            if ($token->is(T_VARIABLE) && str_contains($comment, $token->text)) {
                return true;
            }
        }

        return false;
    }

    /** Whether the `[` starts a list of variables to assign, not an array. */
    private function isDestructuring(int $open): bool
    {
        $end = $this->tokens->blockEnd($open);
        if (null === $end) {
            return false;
        }

        if ($this->textIs($this->tokens->next($end), '=')) {
            return true;
        }

        $previous = $this->tokens->previous($open);
        // `foreach ($a as $k => [$b])`.
        if ($this->tokens->is($previous, T_DOUBLE_ARROW)) {
            $key = $this->tokens->previous((int) $previous);

            return $this->tokens->is(null === $key ? null : $this->tokens->previous($key), T_AS);
        }

        // `foreach ($a as [$b])`.
        if ($this->tokens->is($previous, T_AS)) {
            return true;
        }

        // A list nested in another one, but not under a key, as in PHP-CS-Fixer.
        if (!$this->textIs($previous, '[') && !$this->textIs($previous, ',')) {
            return false;
        }

        $outer = $this->enclosingBracket($open);

        return null !== $outer && $this->isDestructuring($outer);
    }

    /** The `[` around a token, when there is no other bracket in between. */
    private function enclosingBracket(int $index): ?int
    {
        $depth = 0;
        for ($i = $index - 1; $i >= 0; --$i) {
            $token = $this->tokens->all[$i];
            if (in_array($token->text, [')', ']', '}'], true)) {
                ++$depth;
            } elseif (in_array($token->text, ['(', '[', '{', '#[', '${'], true) || $token->is(T_CURLY_OPEN)) {
                if (0 === $depth) {
                    return '[' === $token->text ? $i : null;
                }

                --$depth;
            }
        }

        return null;
    }

    private function nextText(int $index, string $text): ?int
    {
        for ($i = $index + 1, $count = count($this->tokens->all); $i < $count; ++$i) {
            if ($this->tokens->all[$i]->text === $text) {
                return $i;
            }
        }

        return null;
    }

    private function previousNonWhitespace(int $index): ?int
    {
        for ($i = $index - 1; $i >= 0; --$i) {
            if (!$this->tokens->is($i, T_WHITESPACE)) {
                return $i;
            }
        }

        return null;
    }

    private function blockStart(int $close): ?int
    {
        $depth = 0;
        for ($i = $close; $i >= 0; --$i) {
            $text = $this->tokens->all[$i]->text;
            if (')' === $text) {
                ++$depth;
            } elseif ('(' === $text && --$depth === 0) {
                return $i;
            }
        }

        return null;
    }

    private function textIs(?int $index, string $text): bool
    {
        return null !== $index && ($this->tokens->all[$index]->text ?? null) === $text;
    }
}
