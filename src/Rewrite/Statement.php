<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rewrite;

/**
 * How far a statement of {@see Code} reaches and, for a control structure, its
 * parts, in braced, braceless and alternative syntax, nested in any order.
 */
final class Statement
{
    private const ALTERNATIVE_ENDS = [
        T_DECLARE => T_ENDDECLARE,
        T_FOR => T_ENDFOR,
        T_FOREACH => T_ENDFOREACH,
        T_IF => T_ENDIF,
        T_SWITCH => T_ENDSWITCH,
        T_WHILE => T_ENDWHILE,
    ];

    /**
     * @param int                                                       $end       the last token of the statement
     * @param list<array{keyword: int, head: int, body: int, end: int}> $parts
     *                                                                             of a control structure: its keyword and each one that continues
     *                                                                             it, with the last token of the head and the first and last token
     *                                                                             of the body. The body of an alternative block starts at its `:`.
     * @param int|null                                                  $outerElse an `else` or `elseif` right after the
     *                                                                             statement, which continues an `if` around it
     */
    private function __construct(
        public readonly int $end,
        public readonly array $parts,
        public readonly ?int $outerElse,
    ) {
    }

    /**
     * The statement starting at `$start`, which is no declaration.
     *
     * @return self|null null where the end is not certain, as with a label in
     *                   place of a body: a label is a whole statement, so what
     *                   follows it belongs to no body
     */
    public static function at(Code $code, int $start): ?self
    {
        if ($code->is($start, '{')) {
            return self::ending($code, $code->blockEnd($start));
        }

        if ($code->is($start, ';', T_CLOSE_TAG)) {
            return self::ending($code, $start);
        }

        if ($code->is($start, T_STRING) && ':' === $code->token((int) $code->next($start))->text) {
            return null;
        }

        if (!$code->is($start, T_DECLARE, T_DO, T_FOR, T_FOREACH, T_IF, T_SWITCH, T_TRY, T_WHILE)) {
            return self::simple($code, $start);
        }

        return self::opensAlternative($code, $start) ? self::alternative($code, $start) : self::control($code, $start);
    }

    /** Whether the control keyword is followed by a `:` in place of a body. */
    public static function opensAlternative(Code $code, int $keyword): bool
    {
        return $code->is($code->next(self::head($code, $keyword)), ':');
    }

    private static function head(Code $code, int $keyword): int
    {
        if ($code->is($keyword, T_DO, T_ELSE, T_FINALLY, T_TRY)) {
            return $keyword;
        }

        $open = $code->next($keyword);

        return null !== $open && $code->is($open, '(') ? $code->blockEnd($open) : $keyword;
    }

    /** The next token of the program: `?> <?php` between two adds nothing. */
    private static function after(Code $code, int $index): ?int
    {
        do {
            $index = $code->next($index);
        } while (null !== $index && $code->is($index, T_OPEN_TAG));

        return $index;
    }

    /** @param list<array{keyword: int, head: int, body: int, end: int}> $parts */
    private static function ending(Code $code, int $end, array $parts = []): self
    {
        $next = self::after($code, $end);

        return new self($end, $parts, $code->is($next, T_ELSE, T_ELSEIF) ? $next : null);
    }

    private static function simple(Code $code, int $start): ?self
    {
        for ($i = $start, $count = $code->count(); $i < $count; ++$i) {
            if ($code->isBlockStart($i)) {
                $i = $code->blockEnd($i);
            } elseif ($code->is($i, ';', T_CLOSE_TAG)) {
                return self::ending($code, $i);
            }
        }

        return null;
    }

    private static function alternative(Code $code, int $start): ?self
    {
        $keyword = $code->token($start)->id;
        $closer = self::ALTERNATIVE_ENDS[$keyword] ?? null;
        if (null === $closer) {
            return null;
        }

        $parts = [];
        $head = self::head($code, $start);
        $body = (int) $code->next($head);
        $depth = 0;
        for ($i = $body + 1, $count = $code->count(); $i < $count; ++$i) {
            if ($code->is($i, $keyword) && self::opensAlternative($code, $i)) {
                ++$depth;
            } elseif ($code->is($i, $closer) && 0 !== $depth) {
                --$depth;
            } elseif (
                $code->is($i, $closer)
                || 0 === $depth
                && T_IF === $keyword
                && $code->is($i, T_ELSE, T_ELSEIF)
                && self::opensAlternative($code, $i)
            ) {
                $parts[] = ['keyword' => $start, 'head' => $head, 'body' => $body, 'end' => (int) $code->previous($i)];
                if ($code->is($i, $closer)) {
                    $semicolon = $code->next($i);

                    return self::ending($code, $code->is($semicolon, ';', T_CLOSE_TAG) ? (int) $semicolon : $i, $parts);
                }

                $start = $i;
                $head = self::head($code, $i);
                $body = (int) $code->next($head);
                $i = $body;
            }
        }

        return null;
    }

    private static function control(Code $code, int $start): ?self
    {
        $first = self::part($code, $start);
        if (null === $first) {
            return null;
        }

        $parts = [$first];
        $end = $first['end'];
        $keyword = $code->token($start)->id;

        if (T_DO === $keyword) {
            $while = self::after($code, $end);
            if (null === $while || !$code->is($while, T_WHILE)) {
                return null;
            }

            $head = self::head($code, $while);
            $semicolon = $code->next($head);
            if (null === $semicolon || !$code->is($semicolon, ';', T_CLOSE_TAG)) {
                return null;
            }

            $parts[] = ['keyword' => $while, 'head' => $head, 'body' => $semicolon, 'end' => $semicolon];

            return self::ending($code, $semicolon, $parts);
        }

        [$continuations, $last] = match ($keyword) {
            T_IF => [[T_ELSE, T_ELSEIF], T_ELSE],
            T_TRY => [[T_CATCH, T_FINALLY], T_FINALLY],
            default => [[], null],
        };

        while ([] !== $continuations) {
            $next = self::after($code, $end);
            if (null === $next || !$code->is($next, ...$continuations)) {
                break;
            }

            $part = self::part($code, $next);
            if (null === $part) {
                return null;
            }

            $parts[] = $part;
            $end = $part['end'];
            if (null !== $last && $code->is($next, $last)) {
                break;
            }
        }

        return self::ending($code, $end, $parts);
    }

    /** @return array{keyword: int, head: int, body: int, end: int}|null */
    private static function part(Code $code, int $keyword): ?array
    {
        $head = self::head($code, $keyword);
        $body = $code->next($head);
        if (null === $body || $code->is($body, ':')) {
            return null;
        }

        $statement = self::at($code, $body);

        return (
            null === $statement
                ? null
                : ['keyword' => $keyword, 'head' => $head, 'body' => $body, 'end' => $statement->end]
        );
    }
}
