<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/**
 * One member of a class-like body, or one promoted constructor parameter. All
 * positions are token indexes.
 */
final class ClassMember
{
    public const METHOD = 'method';
    public const PROPERTY = 'property';
    public const PROMOTED_PROPERTY = 'promoted_property';
    public const CONSTANT = 'const';
    public const ENUM_CASE = 'case';
    public const TRAIT_USE = 'use';

    /**
     * @param int            $first     the first token that is not whitespace or a comment, attributes included
     * @param int            $keyword   `function`, `const`, `case` or `use`; the first variable of a property
     * @param int            $end       the closing `;` or `}`; for a promoted property, its variable
     * @param list<Modifier> $modifiers in source order
     * @param int|null       $type      the first token of a property's type
     * @param string|null    $name      of a method, as written
     */
    public function __construct(
        public readonly string $kind,
        public readonly int $first,
        public readonly int $keyword,
        public readonly int $end,
        public readonly array $modifiers,
        public readonly ?int $type = null,
        public readonly ?string $name = null,
        public readonly ?int $nameIndex = null,
    ) {
    }

    public function modifier(string ...$names): ?Modifier
    {
        foreach ($this->modifiers as $modifier) {
            if (in_array($modifier->name, $names, true)) {
                return $modifier;
            }
        }

        return null;
    }
}
