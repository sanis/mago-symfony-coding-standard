<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Imports;

/**
 * What a name in the code stands for.
 *
 * Ported from PHP-CS-Fixer's `TokensAnalyzer`, `FunctionsAnalyzer`,
 * `ClassyAnalyzer` and `GotoLabelAnalyzer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class Usages
{
    private const RESERVED_TYPES = [
        'array',
        'bool',
        'callable',
        'false',
        'float',
        'int',
        'iterable',
        'list',
        'mixed',
        'never',
        'null',
        'object',
        'parent',
        'resource',
        'self',
        'static',
        'string',
        'true',
        'void',
    ];

    private const CLASSY = [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM];

    private const OBJECT_OPERATORS = [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR];

    private const NAME_PARTS = [T_STRING, T_NS_SEPARATOR, Token::NAMESPACE_OPERATOR];

    private const DECLARED_TYPE = ['type', 'function-type', 'catch-type'];

    private readonly bool $hasEnum;

    public function __construct(
        private readonly Buffer $tokens,
    ) {
        $hasEnum = false;
        for ($index = 0, $count = $tokens->count(); $index < $count; ++$index) {
            $hasEnum = $hasEnum || $tokens->is($index, T_ENUM);
        }

        $this->hasEnum = $hasEnum;
    }

    public static function isReservedType(string $name): bool
    {
        return in_array(strtolower($name), self::RESERVED_TYPES, true);
    }

    public function isConstant(int $index): bool
    {
        $tokens = $this->tokens;
        $next = $tokens->next($index);
        if (
            $tokens->is($next, '(', '{', T_DOUBLE_COLON, T_ELLIPSIS, T_NS_SEPARATOR, T_VARIABLE)
            || $this->isTypePunctuation($next, '|', '&')
            || $this->isReturnReference($next)
        ) {
            return false;
        }

        $previous = $tokens->previous($index);
        // `foreach (FOO as $_)`
        if ($tokens->is($next, T_AS) && !$tokens->is($previous, '(')) {
            return false;
        }

        if (
            $tokens->is($previous, T_AS, T_CONST, T_DOUBLE_COLON, T_FUNCTION, T_GOTO, ...self::CLASSY, ...self::OBJECT_OPERATORS)
            || $tokens->hasRole($previous, 'group-open', 'type-colon')
            || $this->isTypePunctuation($previous, '|', '&')
        ) {
            return false;
        }

        if ($this->hasEnum && $tokens->is($previous, T_CASE)) {
            if (!$tokens->is($tokens->previousOf($index, T_SWITCH, T_ENUM), T_SWITCH)) {
                return false;
            }
        }

        while ($tokens->is($previous, T_ARRAY, ...self::NAME_PARTS) && null !== $previous) {
            $previous = $tokens->previous($previous);
        }

        if (
            $tokens->is($previous, T_EXTENDS, T_IMPLEMENTS, T_INSTANCEOF, T_INSTEADOF, T_NAMESPACE, T_NEW, T_USE, T_CONST)
            || $tokens->hasRole($previous, 'const-import', 'function-import', 'type-colon')
            || $this->isTypePunctuation($previous, '?', '|', '&', ')')
        ) {
            return false;
        }

        // `FOO & $bar` is a parameter passed by reference, or a bit operation.
        if ('&' === $tokens->text($next) && $tokens->is($tokens->next((int) $next), T_VARIABLE)) {
            $check = $tokens->previousOf((int) $previous, ';', '{', '}', T_FUNCTION, T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO);
            if ($tokens->is($check, T_FUNCTION)) {
                return false;
            }
        }

        // `extends`, `implements` and trait `use` lists.
        if ($tokens->is($previous, ',')) {
            $check = $previous;
            while (null !== $check && $tokens->is($check, ',', T_AS, ...self::NAME_PARTS)) {
                $check = $tokens->previous($check);
            }

            if ($tokens->is($check, T_EXTENDS, T_IMPLEMENTS, T_USE) || $tokens->hasRole($check, 'group-open')) {
                return false;
            }
        }

        // `"$foo[bar]"`
        if ($tokens->is($previous, '[') && $tokens->is($next, ']')) {
            if ($tokens->is($tokens->next((int) $next), '"', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES, T_ENCAPSED_AND_WHITESPACE, T_VARIABLE)) {
                return false;
            }
        }

        if ($tokens->hasRole($index, 'attribute-name') || $this->isGotoLabel($next)) {
            return false;
        }

        while (null !== $previous && ($tokens->is($previous, ...self::NAME_PARTS) || $this->isTypePunctuation($previous, '|'))) {
            $previous = $tokens->previous($previous);
        }

        return !($tokens->is($previous, '(') && $tokens->is($tokens->previous((int) $previous), T_CATCH));
    }

    public function isClassy(int $index): bool
    {
        $tokens = $this->tokens;
        if (self::isReservedType($tokens->text($index))) {
            return false;
        }

        $next = $tokens->next($index);
        if ($tokens->is($next, T_NS_SEPARATOR)) {
            return false;
        }

        if ($tokens->is($next, T_DOUBLE_COLON, T_ELLIPSIS, T_VARIABLE) || $this->isTypePunctuation($next, '|', '&')) {
            return true;
        }

        $previous = $tokens->previous($index);
        while (null !== $previous && $tokens->is($previous, ...self::NAME_PARTS)) {
            $previous = $tokens->previous($previous);
        }

        if (
            $tokens->is($previous, T_EXTENDS, T_INSTANCEOF, T_INSTEADOF, T_IMPLEMENTS, T_NEW)
            || $tokens->hasRole($previous, 'type-colon')
            || $this->isTypePunctuation($previous, '?', '|', '&')
            || $tokens->is($previous, T_USE)
            && $tokens->hasRole($previous, 'trait')
        ) {
            return true;
        }

        if ($tokens->is($next, ')') && $tokens->is($previous, '(') && $tokens->is($tokens->previous((int) $previous), T_CATCH)) {
            return true;
        }

        if ($tokens->hasRole($index, 'attribute-name')) {
            return true;
        }

        if ('&' === $tokens->text($next) && $tokens->is($tokens->next((int) $next), T_VARIABLE)) {
            $check = $tokens->previousOf((int) $previous + 1, ';', '{', '}', T_FUNCTION, T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO);

            return $tokens->is($check, T_FUNCTION);
        }

        if (!$tokens->is($previous, ',')) {
            return false;
        }

        do {
            $previous = $tokens->previous((int) $previous);
        } while (null !== $previous && $tokens->is($previous, ',', ...self::NAME_PARTS));

        return $tokens->is($previous, T_IMPLEMENTS) || $tokens->is($previous, T_USE) && $tokens->hasRole($previous, 'trait');
    }

    /** Whether the name is called, and may be a global function. */
    public function isGlobalFunctionCall(int $index): bool
    {
        $tokens = $this->tokens;
        $open = $tokens->next($index);
        if (null === $open || '(' !== $tokens->text($open)) {
            return false;
        }

        $previous = $tokens->previous($index);
        $isQualified = $tokens->is($previous, T_NS_SEPARATOR);
        if ($isQualified) {
            $previous = $tokens->previous((int) $previous);
        }

        if (
            $tokens->is($previous, T_DOUBLE_COLON, T_EXTENDS, T_FUNCTION, T_IMPLEMENTS, T_INSTANCEOF, T_INSTEADOF, T_NAMESPACE, T_NEW, T_STRING, Token::NAMESPACE_OPERATOR, ...self::OBJECT_OPERATORS)
            || $this->isReturnReference($previous)
        ) {
            return false;
        }

        // `strlen(...)`
        $argument = $tokens->next($open);
        if ($tokens->is($argument, T_ELLIPSIS) && $tokens->is($tokens->next((int) $argument), ')')) {
            return false;
        }

        if ($isQualified) {
            return true;
        }

        return !$tokens->hasRole($index, 'attribute-name');
    }

    /** Whether `$colon` ends a `goto` label. */
    public function isGotoLabel(?int $colon): bool
    {
        if (null === $colon || ':' !== $this->tokens->text($colon)) {
            return false;
        }

        $name = $this->tokens->previous($colon);
        if (!$this->tokens->is($name, T_STRING)) {
            return false;
        }

        return $this->tokens->is($this->tokens->previous((int) $name), ':', ';', '{', '}', T_OPEN_TAG);
    }

    /** Whether the token is one of these characters, as part of a declared type. */
    private function isTypePunctuation(?int $index, string ...$characters): bool
    {
        return (
            null !== $index
                && in_array($this->tokens->text($index), $characters, true)
                && $this->tokens->hasRole($index, ...self::DECLARED_TYPE)
        );
    }

    private function isReturnReference(?int $index): bool
    {
        return null !== $index && '&' === $this->tokens->text($index) && $this->tokens->is($this->tokens->previous($index), T_FUNCTION, T_FN);
    }
}
