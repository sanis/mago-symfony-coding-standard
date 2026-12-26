<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

/**
 * A tag and the lines that belong to it.
 *
 * Ported from PHP-CS-Fixer's `DocBlock\Annotation` and `DocBlock\Tag`
 * (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class Annotation
{
    public readonly int $end;

    /**
     * @param list<Line> $lines shared with the docblock, so editing them edits it
     */
    public function __construct(
        private readonly array $lines,
        public readonly int $start,
    ) {
        $this->end = $start + count($lines) - 1;
    }

    public function getContent(): string
    {
        return implode('', array_map(static fn (Line $line): string => $line->content, $this->lines));
    }

    /** The tag name without `@`, or `other` when there is none. */
    public function getTagName(): string
    {
        return Preg::match('/@[a-zA-Z0-9_-]+(?=\s|$)/', $this->lines[0]->content ?? '', $matches)
            ? substr($matches[0], 1)
            : 'other';
    }

    /**
     * The types the tag declares, split on the top-level `|` or `&`.
     *
     * Only meaningful for tags that take a type, such as `@param` and `@return`.
     *
     * @return list<string>
     */
    public function getTypes(): array
    {
        $types = $this->getTypesContent();
        if (null === $types) {
            return [];
        }

        try {
            return (new TypeNode($types))->getTypes();
        } catch (\UnexpectedValueException) {
            return [$types];
        }
    }

    /** The types as written, or null when the annotation has none that can be read. */
    public function getTypesContent(): ?string
    {
        $pattern =
            '{^(?:\h*\*|/\*\*)[\h*]*@'
            .$this->getTagName()
            .'\h+'
            .TypeExpression::REGEX_TYPES
            .'(?:(?:[*\h\v]|\&?[\.\$\s]).*)?\r?$}is';

        return Preg::match($pattern, $this->getContent(), $matches) ? $matches['types'] : null;
    }

    /** The `$name` a `@param` annotation documents. */
    public function getVariableName(): ?string
    {
        $pattern = sprintf(
            '/@%s\s+(%s\s*)?(&\s*)?(\.{3}\s*)?(?<variable>\$%s)(?:.*|$)/',
            $this->getTagName(),
            preg_quote($this->getTypesContent() ?? '', '/'),
            TypeExpression::REGEX_IDENTIFIER,
        );

        return Preg::match($pattern, $this->getContent(), $matches) ? $matches['variable'] : null;
    }

    /** Removes the annotation, keeping the docblock's opening and closing markers. */
    public function remove(): void
    {
        foreach ($this->lines as $line) {
            if ($line->isTheStart() && $line->isTheEnd()) {
                $line->remove();
            } elseif ($line->isTheStart()) {
                $line->content = Preg::replace('#(\s*/\*\*).*#', '$1', $line->content);
            } elseif ($line->isTheEnd()) {
                $line->content = Preg::replace('#(\s*)\S.*(\*/.*)#', '$1$2', $line->content);
            } else {
                $line->remove();
            }
        }
    }
}
