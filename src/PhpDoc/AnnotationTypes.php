<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

/**
 * The annotations that declare types, and writing their types back into the docblock.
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
        'phpstan-import-type',
        'phpstan-type',
        'phpstan-var',
        'property',
        'property-read',
        'property-write',
        'psalm-import-type',
        'psalm-type',
        'psalm-var',
        'return',
        'throws',
        'type',
        'var',
    ];

    private function __construct()
    {
    }

    public static function takesType(string $tag): bool
    {
        return in_array($tag, self::TAGS_WITH_TYPES, true);
    }

    /** @return list<Annotation> the annotations whose tag takes a type */
    public static function annotations(DocBlock $doc): array
    {
        return $doc->getAnnotationsOfType(self::TAGS_WITH_TYPES);
    }

    /**
     * Puts `$types` where {@see Annotation::getTypesContent()} found the types, line by line.
     *
     * `$types` has to span as many lines as what it replaces.
     */
    public static function write(DocBlock $doc, Annotation $annotation, string $types): void
    {
        $old = $annotation->getTypesContent();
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
