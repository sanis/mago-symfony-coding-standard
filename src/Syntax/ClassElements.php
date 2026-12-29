<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/**
 * Every class-like body of one file and its members, in the order of their
 * keywords.
 *
 * Members are read from the body's opening brace on, each to its own `;` or
 * closing brace with every bracket in between matched. A body that does not
 * read that way to its end is left out, so that no rule guesses at it.
 */
final class ClassElements
{
    private const MODIFIERS = ['public', 'protected', 'private', 'static', 'abstract', 'final', 'readonly', 'var', 'public(set)', 'protected(set)', 'private(set)'];

    private const OPENINGS = ['(', '[', '#[', '{', '${'];

    /** @var list<ClassLike> */
    public readonly array $all;

    /** @var array<string, true> names of properties with hooks, including promoted properties */
    private array $hooked = [];

    public function __construct(
        private readonly Tokens $tokens,
    ) {
        $classes = [];
        foreach ($tokens->all as $index => $token) {
            if ($token->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM]) && !$tokens->is($tokens->previous($index), T_DOUBLE_COLON)) {
                $class = $this->read($index);
                if (null !== $class) {
                    $classes[] = $class;
                }
            }
        }

        $this->all = $classes;
    }

    public function hasHooks(string $name): bool
    {
        return isset($this->hooked[$name]);
    }

    private function read(int $keyword): ?ClassLike
    {
        $tokens = $this->tokens;
        $previous = $tokens->previous($keyword);
        $modifiers = [];
        while (null !== $previous && $tokens->is($previous, T_FINAL, T_ABSTRACT, T_STRING, T_READONLY) && in_array(strtolower($tokens->all[$previous]->text), ['final', 'abstract', 'readonly'], true)) {
            $modifiers[] = strtolower($tokens->all[$previous]->text);
            $previous = $tokens->previous($previous);
        }

        // `new`, then attributes and `readonly`, makes the class anonymous.
        while (null !== $previous && ']' === $tokens->all[$previous]->text) {
            $previous = $this->beforeAttribute($previous);
        }

        $anonymous = $tokens->is($previous, T_NEW);
        $next = $tokens->next($keyword);
        if (null === $next) {
            return null;
        }

        $nameIndex = null;
        $from = $next;
        if (!$anonymous) {
            $nameIndex = $next;
            $from = $tokens->next($next);
        } elseif ('(' === $tokens->all[$next]->text) {
            $end = $tokens->blockEnd($next);
            $from = null === $end ? null : $tokens->next($end);
        }

        $extends = null;
        while (null !== $from && '{' !== $tokens->all[$from]->text) {
            if (in_array($tokens->all[$from]->text, ['(', ')', ';', '}'], true)) {
                return null;
            }

            if ($tokens->is($from, T_EXTENDS)) {
                $extends = $tokens->next($from);
            }

            $from = $tokens->next($from);
        }

        if (null === $from) {
            return null;
        }

        $members = [];
        $current = $tokens->next($from);
        while (null !== $current && '}' !== $tokens->all[$current]->text) {
            $read = $this->member($current);
            if (null === $read) {
                return null;
            }

            array_push($members, ...$read);
            $current = $tokens->next($read[0]->end);
        }

        if (null === $current) {
            return null;
        }

        return new ClassLike(
            $keyword,
            $tokens->all[$keyword]->id,
            null === $nameIndex ? null : $tokens->all[$nameIndex]->text,
            $modifiers,
            $extends,
            $from,
            $current,
            $members,
        );
    }

    private function beforeAttribute(int $close): ?int
    {
        $depth = 0;
        for ($i = $close; $i >= 0; --$i) {
            $text = $this->tokens->all[$i]->text;
            if (']' === $text) {
                ++$depth;
            } elseif (('[' === $text || '#[' === $text) && 0 === --$depth) {
                return '#[' === $text ? $this->tokens->previous($i) : null;
            }
        }

        return null;
    }

    /**
     * The member that starts at `$first`, followed by the properties its
     * parameters promote.
     *
     * @return non-empty-list<ClassMember>|null
     */
    private function member(int $first): ?array
    {
        [$modifiers, $current] = $this->modifiers($first);
        if (null === $current) {
            return null;
        }

        $token = $this->tokens->all[$current];
        if ($token->is(T_FUNCTION)) {
            return $this->method($first, $current, $modifiers);
        }

        if ($token->is([T_CONST, T_CASE])) {
            $end = $this->statementEnd($current);

            return null === $end ? null : [new ClassMember($token->is(T_CONST) ? ClassMember::CONSTANT : ClassMember::ENUM_CASE, $first, $current, $end, $modifiers)];
        }

        if ($token->is(T_USE)) {
            $end = $this->useEnd($current);

            return null === $end ? null : [new ClassMember(ClassMember::TRAIT_USE, $first, $current, $end, $modifiers)];
        }

        // A property, after its type if it has one.
        $type = $token->is(T_VARIABLE) ? null : $current;
        while (null !== $current && !$this->tokens->is($current, T_VARIABLE)) {
            if (in_array($this->tokens->all[$current]->text, [';', '{', '}'], true)) {
                return null;
            }

            $current = $this->tokens->next($current);
        }

        $end = null === $current ? null : $this->statementEnd($current);
        if (null !== $current && $this->tokens->is($end, ord('}'))) {
            $this->hooked[substr($this->tokens->all[$current]->text, 1)] = true;
        }

        return null === $current || null === $end ? null : [new ClassMember(ClassMember::PROPERTY, $first, $current, $end, $modifiers, $type)];
    }

    /** @return array{list<Modifier>, int|null} the modifiers from `$first` on, after any attributes, and what follows */
    private function modifiers(int $first): array
    {
        $tokens = $this->tokens;
        $current = $first;
        while (null !== $current && '#[' === $tokens->all[$current]->text) {
            $end = $tokens->blockEnd($current);
            $current = null === $end ? null : $tokens->next($end);
        }

        $modifiers = [];
        while (null !== $current) {
            $name = strtolower((string) preg_replace('/\s+/', '', $tokens->all[$current]->text));
            if (!in_array($name, self::MODIFIERS, true)) {
                break;
            }

            $last = $current;
            $open = $tokens->next($current);
            $set = null === $open ? null : $tokens->next($open);
            $close = null === $set ? null : $tokens->next($set);
            if (null !== $open && null !== $set && null !== $close && '(' === $tokens->all[$open]->text && 'set' === strtolower($tokens->all[$set]->text) && ')' === $tokens->all[$close]->text) {
                $name .= '(set)';
                $last = $close;
            }

            $modifiers[] = new Modifier($name, $current, $last);
            $current = $tokens->next($last);
        }

        return [$modifiers, $current];
    }

    /**
     * @param list<Modifier> $modifiers
     *
     * @return non-empty-list<ClassMember>|null
     */
    private function method(int $first, int $keyword, array $modifiers): ?array
    {
        $tokens = $this->tokens;
        $nameIndex = $tokens->next($keyword);
        if (null !== $nameIndex && '&' === $tokens->all[$nameIndex]->text) {
            $nameIndex = $tokens->next($nameIndex);
        }

        $open = null === $nameIndex ? null : $tokens->next($nameIndex);
        if (null === $nameIndex || null === $open || '(' !== $tokens->all[$open]->text) {
            return null;
        }

        $close = $tokens->blockEnd($open);
        $body = null === $close ? null : $tokens->next($close);
        while (null !== $body && ';' !== $tokens->all[$body]->text && '{' !== $tokens->all[$body]->text) {
            // Only a return type stands here, and it may hold parentheses.
            $body = $tokens->next($body);
        }

        $end = null === $body || ';' === $tokens->all[$body]->text ? $body : $tokens->blockEnd($body);
        if (null === $close || null === $end) {
            return null;
        }

        $name = $tokens->all[$nameIndex]->text;
        $members = [new ClassMember(ClassMember::METHOD, $first, $keyword, $end, $modifiers, name: $name, nameIndex: $nameIndex)];
        if (0 === strcasecmp($name, '__construct')) {
            array_push($members, ...$this->promoted($open, $close));
        }

        return $members;
    }

    /** @return list<ClassMember> */
    private function promoted(int $open, int $close): array
    {
        $tokens = $this->tokens;
        $members = [];
        $current = $tokens->next($open);
        while (null !== $current && $current < $close) {
            [$modifiers, $afterModifiers] = $this->modifiers($current);
            $variable = null;
            $type = null;
            $closure = false;
            // The parameter ends at the first `,` outside all brackets.
            for ($i = $current; $i < $close; ++$i) {
                $text = $tokens->all[$i]->text;
                if ($tokens->is($i, T_FUNCTION)) {
                    $closure = true;
                } elseif (in_array($text, self::OPENINGS, true)) {
                    $end = $tokens->blockEnd($i);
                    if (null === $end) {
                        break;
                    }

                    if (null !== $variable && [] !== $modifiers && $this->isHookOpening($i, $closure)) {
                        $this->hooked[substr($tokens->all[$variable]->text, 1)] = true;
                    }

                    $closure = $closure && !$tokens->is($i, ord('{'));
                    $i = $end;
                } elseif (',' === $text) {
                    break;
                } elseif (null === $variable && $tokens->is($i, T_VARIABLE)) {
                    $variable = $i;
                }
            }

            if (null !== $variable && [] !== $modifiers) {
                if (null !== $afterModifiers && !$tokens->is($afterModifiers, T_VARIABLE) && !in_array($tokens->all[$afterModifiers]->text, ['&', '...'], true)) {
                    $type = $afterModifiers;
                }

                $members[] = new ClassMember(ClassMember::PROMOTED_PROPERTY, $current, $variable, $variable, $modifiers, $type);
            }

            $current = $tokens->next($i);
        }

        return $members;
    }

    /** The `;` that ends a constant, case or property, or the `}` of its hooks. */
    private function statementEnd(int $from): ?int
    {
        $tokens = $this->tokens;
        $closure = false;
        for ($i = $tokens->next($from); null !== $i; $i = $tokens->next($i)) {
            $text = $tokens->all[$i]->text;
            if (';' === $text) {
                return $i;
            }

            if ($tokens->is($i, T_FUNCTION)) {
                $closure = true;
            } elseif (in_array($text, self::OPENINGS, true)) {
                $end = $tokens->blockEnd($i);
                if (null === $end) {
                    return null;
                }

                // A closure's body does not end the statement; property hooks do.
                if ($this->isHookOpening($i, $closure)) {
                    return $end;
                }

                $closure = $closure && !$tokens->is($i, ord('{'));
                $i = $end;
            } elseif ('}' === $text || ')' === $text || ']' === $text) {
                return null;
            }
        }

        return null;
    }

    private function isHookOpening(int $index, bool $closure): bool
    {
        return $this->tokens->is($index, ord('{')) && !$closure && !$this->tokens->is($this->tokens->previous($index), T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR);
    }

    private function useEnd(int $keyword): ?int
    {
        $tokens = $this->tokens;
        for ($i = $tokens->next($keyword); null !== $i; $i = $tokens->next($i)) {
            $text = $tokens->all[$i]->text;
            if (';' === $text) {
                return $i;
            }

            if ('{' === $text) {
                return $tokens->blockEnd($i);
            }
        }

        return null;
    }
}
