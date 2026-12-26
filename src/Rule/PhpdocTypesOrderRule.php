<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\AnnotationTypes;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\PhpDoc\TypeExpression;
use Sanis\MagoSymfony\PhpDoc\TypeNode;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_types_order` as Symfony sets it: `null` comes last and
 * the other types keep their order.
 *
 * Ported from `PhpdocTypesOrderFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocTypesOrderRule extends AbstractDocBlockRule
{
    protected function fixerName(): string
    {
        return 'phpdoc_types_order';
    }

    protected function name(): string
    {
        return 'PHPDoc types order';
    }

    protected function message(): string
    {
        return 'Write `null` as the last type.';
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        $doc = new DocBlock($docBlock);
        foreach (AnnotationTypes::annotations($doc) as $annotation) {
            $types = AnnotationTypes::read($annotation);
            if (null !== $types) {
                AnnotationTypes::write($doc, $annotation, $this->sortAnnotation($types));
            }

            // The parameters of a `@method` signature.
            $line = $doc->getLine($annotation->start);
            if (null !== $line) {
                $line->content = Preg::replaceCallback(
                    '/\*\h*@method\h+'.TypeExpression::REGEX_TYPES.'\h+\K(?&callable)/',
                    fn (array $matches): string => $this->sortParameters($matches[0]),
                    $line->content,
                );
            }
        }

        return $doc->getContent();
    }

    private function sortParameters(string $signature): string
    {
        try {
            return $this->sorted($signature)->toString();
        } catch (\UnexpectedValueException) {
            return $signature;
        }
    }

    /** As in PHP-CS-Fixer, the outermost `|` or `&` loses the spaces around it. */
    private function sortAnnotation(string $types): string
    {
        try {
            $glue = (new TypeNode($types))->getTypesGlue() ?? '|';

            return implode($glue, $this->sorted($types)->getTypes());
        } catch (\UnexpectedValueException) {
            // Text that only looks like a type, such as a description.
            return $types;
        }
    }

    private function sorted(string $types): TypeNode
    {
        return (new TypeNode($types))->sortTypes(
            static fn (TypeNode $a, TypeNode $b): int => self::isNull($a) <=> self::isNull($b),
        );
    }

    private static function isNull(TypeNode $type): bool
    {
        return 'null' === strtolower(Preg::replace('/^\(*\??\\\\?/', '', $type->toString()));
    }
}
