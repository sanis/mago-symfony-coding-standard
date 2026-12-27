<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Imports;

/**
 * Marks where a {@see Buffer} declares types, and its attributes.
 *
 * Roles given: `function-type` to a token of a parameter or return type of a
 * `function`, but not of a return type after a `use` list, `type` to one of any
 * other declared type, `catch-type` to one of a `catch`, `type-colon` to the `:`
 * before a return or backing type, and `attribute-name` to the parts of an
 * attribute's name.
 */
final class TypePositions
{
    private const PROPERTY_MODIFIERS = [T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_VAR, T_FINAL, T_ABSTRACT];

    /** @var list<int> the property modifiers, those of `private(set)` and its kind where PHP has them */
    private readonly array $modifiers;

    public function __construct(
        private readonly Buffer $tokens,
    ) {
        $modifiers = self::PROPERTY_MODIFIERS;
        foreach (['T_PUBLIC_SET', 'T_PROTECTED_SET', 'T_PRIVATE_SET'] as $name) {
            if (defined($name)) {
                $modifiers[] = (int) constant($name);
            }
        }

        $this->modifiers = $modifiers;
    }

    public function mark(): void
    {
        for ($index = 0; $index < $this->tokens->count(); ++$index) {
            $token = $this->tokens->token($index);
            if (T_FUNCTION === $token->id && null === $token->role) {
                $this->signature($index, 'function-type');
            } elseif (T_FN === $token->id) {
                $this->signature($index, 'type');
            } elseif (T_CATCH === $token->id) {
                $this->catch($index);
            } elseif (T_ATTRIBUTE === $token->id) {
                $this->attribute($index);
            } elseif ('set' === strtolower($token->text) && $this->takesTypedParameter($index)) {
                $this->signature($index, 'type');
            } elseif (T_ENUM === $token->id) {
                $colon = $this->tokens->next((int) $this->tokens->next($index));
                if ($this->tokens->is($colon, ':')) {
                    $this->returnType((int) $colon, 'type');
                }
            } elseif (
                !$this->tokens->is($this->tokens->previous($index), T_NEW, T_INSTANCEOF)
                && (
                    in_array($token->id, $this->modifiers, true)
                    || 'readonly' === strtolower($token->text)
                    || T_CONST === $token->id
                    && null === $token->role
                )
            ) {
                $this->member($index);
            }
        }
    }

    /** Whether a `(` after `$keyword` ends in a type and its variable, as of a `set` property hook. */
    private function takesTypedParameter(int $keyword): bool
    {
        $open = $this->tokens->next($keyword);
        if (!$this->tokens->is($open, '(')) {
            return false;
        }

        $variable = $this->tokens->previous($this->tokens->blockEnd((int) $open));
        if ($this->tokens->is($variable, ',')) {
            $variable = $this->tokens->previous((int) $variable);
        }

        return (
            $this->tokens->is($variable, T_VARIABLE)
                && $this->tokens->is($this->tokens->previous((int) $variable), T_STRING, T_ARRAY, T_CALLABLE, ')')
        );
    }

    private function signature(int $keyword, string $role): void
    {
        $open = $this->tokens->nextOf($keyword, '(');
        if (null === $open) {
            return;
        }

        $close = $this->tokens->blockEnd($open);
        $expectType = true;
        $depth = 0;
        for ($i = $open + 1; $i < $close; ++$i) {
            if ($this->tokens->is($i, T_ATTRIBUTE)) {
                $i = $this->tokens->blockEnd($i);
            } elseif ($expectType) {
                if ($this->tokens->is($i, T_VARIABLE, T_ELLIPSIS) || $this->isReference($i)) {
                    $expectType = false;
                } elseif (!$this->tokens->is($i, ...$this->modifiers) && 'readonly' !== strtolower($this->tokens->text($i))) {
                    $this->tokens->token($i)->role ??= $role;
                }
            } elseif ($this->tokens->is($i, '(', '[', '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES)) {
                ++$depth;
            } elseif ($this->tokens->is($i, ')', ']', '}')) {
                --$depth;
            } elseif (0 === $depth && $this->tokens->is($i, ',')) {
                $expectType = true;
            }
        }

        $after = $this->tokens->next($close);
        if ($this->tokens->is($after, T_USE)) {
            $after = $this->tokens->next($this->tokens->blockEnd((int) $this->tokens->next((int) $after)));
            $role = 'type';
        }

        if ($this->tokens->is($after, ':')) {
            $this->returnType((int) $after, $role);
        }
    }

    private function isReference(int $index): bool
    {
        return '&' === $this->tokens->text($index) && $this->tokens->is($this->tokens->next($index), T_VARIABLE, T_ELLIPSIS);
    }

    private function returnType(int $colon, string $role): void
    {
        $this->tokens->token($colon)->role = 'type-colon';
        for ($i = $colon + 1; $i < $this->tokens->count() && !$this->tokens->is($i, '{', ';', T_DOUBLE_ARROW); ++$i) {
            $this->tokens->token($i)->role ??= $role;
        }
    }

    private function catch(int $keyword): void
    {
        $open = $this->tokens->next($keyword);
        for ($i = (int) $open + 1; $i < $this->tokens->count() && !$this->tokens->is($i, T_VARIABLE, ')'); ++$i) {
            $this->tokens->token($i)->role ??= 'catch-type';
        }
    }

    /** A typed property or constant: a modifier or `const`, a type, and the name. */
    private function member(int $keyword): void
    {
        $isConstant = $this->tokens->is($keyword, T_CONST);
        $found = [];
        $depth = 0;
        for ($i = $this->tokens->next($keyword); null !== $i; $i = $this->tokens->next($i)) {
            if ($this->tokens->is($i, ...$this->modifiers) || 'readonly' === strtolower($this->tokens->text($i))) {
                continue;
            }

            if (!$this->tokens->is($i, T_STRING, T_NS_SEPARATOR, Buffer::NAMESPACE_OPERATOR, T_ARRAY, T_CALLABLE, T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG, T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG, '?', '|', '(', ')')) {
                break;
            }

            $depth += match ($this->tokens->text($i)) {
                '(' => 1,
                ')' => -1,
                default => 0,
            };
            $found[] = $i;
        }

        // Anything else than a declaration, such as `static::a()` or `new static($b)`, ends otherwise.
        if (0 !== $depth || !$this->tokens->is($i, $isConstant ? '=' : T_VARIABLE)) {
            return;
        }

        if ($isConstant) {
            // The last part is the constant's name, not its type.
            array_pop($found);
        }

        foreach ($found as $index) {
            $this->tokens->token($index)->role ??= 'type';
        }
    }

    private function attribute(int $open): void
    {
        $close = $this->tokens->blockEnd($open);
        $depth = 0;
        $expectName = true;
        for ($i = $open + 1; $i < $close; ++$i) {
            if ($this->tokens->is($i, T_STRING, T_NS_SEPARATOR, Buffer::NAMESPACE_OPERATOR)) {
                if ($expectName) {
                    $this->tokens->token($i)->role = 'attribute-name';
                    $expectName = $this->tokens->is($this->tokens->next($i), T_STRING, T_NS_SEPARATOR);
                }
            } elseif ($this->tokens->is($i, '(', '[', '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES)) {
                ++$depth;
            } elseif ($this->tokens->is($i, ')', ']', '}')) {
                --$depth;
            } elseif (0 === $depth && $this->tokens->is($i, ',')) {
                $expectName = true;
            }
        }
    }
}
