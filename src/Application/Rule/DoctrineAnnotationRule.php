<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

/** "Use attributes to define the Doctrine entity mapping". */
final class DoctrineAnnotationRule extends AbstractAnnotationRule
{
    protected function code(): string
    {
        return 'doctrine-annotation';
    }

    protected function name(): string
    {
        return 'Doctrine mapping annotation';
    }

    protected function message(): string
    {
        return 'Map Doctrine entities with attributes, not annotations.';
    }

    protected function isAnnotation(string $class): bool
    {
        return str_starts_with($class, 'doctrine\orm\mapping\\');
    }
}
