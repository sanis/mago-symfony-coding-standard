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

    /** @var array<int, int>|null the `]` of every list of variables to assign, by its `[` */
    private ?array $destructurings = null;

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
        if ($this->tokens->is($previous, ord(';'))) {
            $close = $this->tokens->previous((int) $previous);
            if (!$this->tokens->is($close, ord(')'))) {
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
        if (null === $next || ord('}') === $this->tokens->all[$next]->id) {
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
            $token->is([T_LIST, T_PRINT, T_ECHO]) => $this->namesVariable($next, $this->firstCloseParenthesis($next), $comment),
            ord('[') === $token->id => $this->namesVariable($next, $this->firstListEnd($next), $comment),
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
            } elseif (ord('(') === $this->tokens->all[$next]->id) {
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

    /** Where PHP-CS-Fixer stops looking for names: the first `)`, unless it closes a `(new ...)`. */
    private function firstCloseParenthesis(int $from): ?int
    {
        $close = $this->tokens->nextOf($from, ')');
        while (null !== $close && $this->wrapsInstantiation($this->blockStart($close))) {
            $close = $this->tokens->nextOf($close, ')');
        }

        return $close;
    }

    /** As PHP-CS-Fixer's `BraceClassInstantiationTransformer` tells these parentheses from others. */
    private function wrapsInstantiation(?int $open): bool
    {
        return null !== $open
            && $this->tokens->is($this->tokens->next($open), T_NEW)
            && !$this->tokens->is(
                $this->tokens->previous($open),
                ord(')'),
                ord(']'),
                T_ARRAY,
                T_CLASS,
                T_ELSEIF,
                T_FOR,
                T_FOREACH,
                T_IF,
                T_STATIC,
                T_STRING,
                T_NAME_QUALIFIED,
                T_NAME_FULLY_QUALIFIED,
                T_NAME_RELATIVE,
                T_SWITCH,
                T_VARIABLE,
                T_WHILE,
            );
    }

    /** Where PHP-CS-Fixer stops looking for names: the first `]` closing a list, even a nested one. */
    private function firstListEnd(int $open): ?int
    {
        $lists = $this->destructurings ??= $this->destructurings();

        return isset($lists[$open])
            ? min(array_filter($lists, static fn (int $end): bool => $end > $open))
            : null;
    }

    /**
     * The lists of variables to assign, as PHP-CS-Fixer's `SquareBraceTransformer` tells them from arrays.
     *
     * @return array<int, int>
     */
    private function destructurings(): array
    {
        $lists = [];
        foreach ($this->tokens->all as $open => $token) {
            if (ord('[') !== $token->id || isset($lists[$open]) || !$this->startsDestructuring($open)) {
                continue;
            }

            $end = (int) $this->tokens->blockEnd($open);
            $lists[$open] = $end;
            $previous = $open;
            for ($i = $this->tokens->next($open); null !== $i && $i < $end; $i = $this->tokens->next($i)) {
                if (
                    ord('[') === $this->tokens->all[$i]->id
                    && (isset($lists[$previous]) || $this->tokens->is($previous, ord(',')))
                ) {
                    $lists[$i] = (int) $this->tokens->blockEnd($i);
                }

                $previous = $i;
            }
        }

        return $lists;
    }

    private function startsDestructuring(int $open): bool
    {
        $end = $this->tokens->blockEnd($open);
        if (null === $end) {
            return false;
        }

        $previous = $this->tokens->previous($open);
        if ($this->tokens->is(
            $previous,
            ord(')'),
            ord(']'),
            ord('"'),
            T_CONSTANT_ENCAPSED_STRING,
            T_STRING,
            T_NAME_QUALIFIED,
            T_NAME_FULLY_QUALIFIED,
            T_NAME_RELATIVE,
            T_STRING_VARNAME,
            T_VARIABLE,
        )) {
            return false;
        }

        // `foreach ($a as [$b])`.
        if ($this->tokens->is($previous, T_AS)) {
            return true;
        }

        // `foreach ($a as $k => [$b])`.
        if ($this->tokens->is($previous, T_DOUBLE_ARROW)) {
            $key = $this->tokens->previous((int) $previous);
            if (!$this->tokens->is($key, T_VARIABLE)) {
                return false;
            }

            if ($this->tokens->is($this->tokens->previous((int) $key), T_AS)) {
                return true;
            }
        }

        return $this->tokens->is($this->tokens->next($end), ord('='));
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
            $id = $this->tokens->all[$i]->id;
            if (ord(')') === $id) {
                ++$depth;
            } elseif (ord('(') === $id && --$depth === 0) {
                return $i;
            }
        }

        return null;
    }
}
