<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * A rule that rewrites single names inside the types of a docblock.
 *
 * Ported from PHP-CS-Fixer's `AbstractPhpdocTypesFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
abstract class AbstractTypeNameRule extends AbstractDocBlockRule
{
    /** Returns the type as it should be written; it is never a union or intersection. */
    abstract protected function normalize(string $type): string;

    final protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        $doc = new DocBlock($docBlock);
        foreach (AnnotationTypes::annotations($doc) as $annotation) {
            $types = AnnotationTypes::read($annotation);
            if (null === $types) {
                continue;
            }

            try {
                $expression = (new TypeNode($types))->mapTypes(
                    fn (TypeNode $type): TypeNode => $type->isCompositeType() ? $type : new TypeNode($this->normalize($type->toString())),
                );
            } catch (\UnexpectedValueException) {
                // Text that only looks like a type, such as a description.
                continue;
            }

            AnnotationTypes::write($doc, $annotation, $expression->toString());
        }

        return $doc->getContent();
    }
}
