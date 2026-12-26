<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

/**
 * The types an annotation declares, read and written back into its docblock.
 *
 * Ported from PHP-CS-Fixer's `DocBlock\Annotation` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class AnnotationTypes
{
    private const TAGS_WITH_TYPES = [
        'extends',
        'implements',
        'method',
        'param',
        'param-out',
        'phpstan-type',
        'phpstan-import-type',
        'property',
        'property-read',
        'property-write',
        'psalm-type',
        'psalm-import-type',
        'return',
        'throws',
        'type',
        'var',
    ];

    private function __construct()
    {
    }

    /** @return list<Annotation> the annotations whose tag takes a type */
    public static function annotations(DocBlock $doc): array
    {
        return $doc->getAnnotationsOfType(self::TAGS_WITH_TYPES);
    }

    /** The types as written, or null when the annotation has none that can be read. */
    public static function read(Annotation $annotation): ?string
    {
        $pattern =
            '{^(?:\h*\*|/\*\*)[\h*]*@'
            .$annotation->getTagName()
            .'\h+'
            .TypeExpression::REGEX_TYPES
            .'(?:(?:[*\h\v]|\&?[\.\$\s]).*)?\r?$}is';

        return Preg::match($pattern, $annotation->getContent(), $matches) ? $matches['types'] : null;
    }

    /**
     * Puts `$types` where {@see read()} found the types, line by line.
     *
     * `$types` has to span as many lines as what it replaces.
     */
    public static function write(DocBlock $doc, Annotation $annotation, string $types): void
    {
        $old = self::read($annotation);
        if (null === $old || $old === $types) {
            return;
        }

        $oldLines = Preg::split('/([^\n\r]+\R*)/', $old);
        foreach (Preg::split('/([^\n\r]+\R*)/', $types) as $i => $new) {
            $line = $doc->getLine($annotation->start + $i);
            if (null === $line || !isset($oldLines[$i])) {
                return;
            }

            $line->content = Preg::replaceCallback(
                '/'.preg_quote($oldLines[$i], '/').'/',
                static fn (): string => $new,
                $line->content,
                1,
            );
        }
    }
}
