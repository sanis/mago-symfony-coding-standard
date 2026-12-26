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

    /** What names a type or a part of it. */
    private const TYPE_NAMES = [
        T_ARRAY,
        T_CALLABLE,
        T_STATIC,
        T_STRING,
        T_NAME_QUALIFIED,
        T_NAME_FULLY_QUALIFIED,
        T_NAME_RELATIVE,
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

    /** @var array<int, int>|null the `]` of every list of variables to assign, by its `[` */
    private ?array $destructurings = null;

    public function __construct(
        private readonly Tokens $tokens,
    ) {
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
            $token->is(T_USE) => $this->isTraitUse($next),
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
            } elseif (ord('(') === $this->tokens->all[$next]->id && !$this->wrapsType($next)) {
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

            if ('T_ENUM' === $this->tokens->all[$i]->getTokenName()) {
                return true;
            }
        }

        return false;
    }

    /** As PHP-CS-Fixer's `UseTransformer`, which takes the first `{` after `class` and the like for its body. */
    private function isTraitUse(int $use): bool
    {
        // The `use` of a closure.
        if ($this->tokens->is($this->tokens->next($use), ord('('))) {
            return false;
        }

        for ($i = 0; $i < $use; ++$i) {
            if (
                !$this->tokens->is($i, T_CLASS, T_TRAIT, T_ENUM)
                || $this->tokens->is($this->tokens->previous($i), T_DOUBLE_COLON)
            ) {
                continue;
            }

            $open = $this->tokens->nextOf($i, '{');
            // Not the `{` of `->{'name'}` or `${'name'}`.
            while (
                null !== $open
                && $this->tokens->is(
                    $this->tokens->previous($open),
                    T_OBJECT_OPERATOR,
                    T_NULLSAFE_OBJECT_OPERATOR,
                    ord('$'),
                )
            ) {
                $open = $this->tokens->nextOf($open, '{');
            }

            if (null !== $open && $open < $use && $use < $this->tokens->blockEnd($open)) {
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

    /** Where PHP-CS-Fixer stops looking for names: the first `)`, unless it closes a `(new ...)` or `(A&B)` type. */
    private function firstCloseParenthesis(int $from): ?int
    {
        $close = $this->tokens->nextOf($from, ')');
        while (
            null !== $close
            && null !== ($open = $this->blockStart($close))
            && (
                $this->wrapsInstantiation($open)
                || $this->wrapsType($open)
            )
        ) {
            $close = $this->tokens->nextOf($close, ')');
        }

        return $close;
    }

    /** As PHP-CS-Fixer's `BraceClassInstantiationTransformer` tells these parentheses from others. */
    private function wrapsInstantiation(int $open): bool
    {
        return (
            $this->tokens->is($this->tokens->next($open), T_NEW)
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
                )
        );
    }

    /** As PHP-CS-Fixer's `DisjunctiveNormalFormTypeParenthesisTransformer` tells these parentheses from others. */
    private function wrapsType(int $open): bool
    {
        $close = $this->tokens->blockEnd($open);

        return (
            $this->isTypeUnion($this->tokens->previous($open))
                || null !== $close
                && $this->isTypeUnion($this->tokens->next($close))
        );
    }

    /** Whether the token is a `|` of a type, as PHP-CS-Fixer's `AbstractTypeTransformer` tells it. */
    private function isTypeUnion(?int $pipe): bool
    {
        if (null === $pipe || ord('|') !== $this->tokens->all[$pipe]->id) {
            return false;
        }

        $typeParts = [ord('|'), '&', ord('('), ord(')'), ...self::TYPE_NAMES];

        $before = $this->tokens->previous($pipe);
        while ($this->tokens->is($before, ...$typeParts)) {
            $before = $this->tokens->previous((int) $before);
        }

        // A return type or the type of a constant.
        if ($this->tokens->is($before, T_CONST) || $this->startsReturnType($before)) {
            return true;
        }

        // The type of a parameter or a property.
        $after = $this->tokens->next($pipe);
        while ($this->tokens->is($after, ...$typeParts)) {
            $after = $this->tokens->next((int) $after);
        }

        if (!$this->tokens->is($after, T_VARIABLE)) {
            return $this->tokens->is($after, T_ELLIPSIS);
        }

        $last = $this->tokens->previous((int) $after);
        if (!$this->tokens->is($last, '&')) {
            return $this->tokens->is($last, ord(')'), ...self::TYPE_NAMES);
        }

        // A reference in a signature, not a bitwise "and".
        for ($i = $pipe - 1; $i >= 0; --$i) {
            if ($this->tokens->is($i, ord('{'), ord('}'), ord(';'), T_CLOSE_TAG, T_FN, T_FUNCTION)) {
                return $this->tokens->is($i, T_FN, T_FUNCTION);
            }
        }

        return false;
    }

    /** As PHP-CS-Fixer's `TypeColonTransformer` tells the `:` of a return type from others. */
    private function startsReturnType(?int $colon): bool
    {
        $close = $this->tokens->is($colon, ord(':')) ? $this->tokens->previous((int) $colon) : null;
        $open = $this->tokens->is($close, ord(')')) ? $this->blockStart((int) $close) : null;
        $previous = null === $open ? null : $this->tokens->previous($open);
        // The name of the function and the `&` of a returned reference.
        foreach ([T_STRING, '&'] as $optional) {
            if ($this->tokens->is($previous, $optional)) {
                $previous = $this->tokens->previous((int) $previous);
            }
        }

        return $this->tokens->is($previous, T_FUNCTION, T_FN, T_USE);
    }

    /** Where PHP-CS-Fixer stops looking for names: the first `]` closing a list, even a nested one. */
    private function firstListEnd(int $open): ?int
    {
        $lists = $this->destructurings ??= $this->destructurings();

        return (
            isset($lists[$open])
                ? min([$lists[$open], ...array_filter($lists, static fn (int $end): bool => $end > $open)])
                : null
        );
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
                    && (
                        isset($lists[$previous])
                        || $this->tokens->is($previous, ord(','))
                    )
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
            } elseif (ord('(') === $id && 0 === --$depth) {
                return $i;
            }
        }

        return null;
    }
}
