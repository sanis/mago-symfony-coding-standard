<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/** A `*Repository` in `Repository` is not empty: it inherits, uses a trait or has a method. */
final class RepositoryClassRule extends AbstractDirectoryRule
{
    public const SUFFIXES = ['Repository'];

    protected function code(): string
    {
        return 'repository-class';
    }

    protected function name(): string
    {
        return 'Repository class';
    }

    protected function message(): string
    {
        return 'A repository in `Repository` extends `ServiceEntityRepository` or has methods of its own.';
    }

    protected function directory(): string
    {
        return 'Repository';
    }

    protected function suffixes(): array
    {
        return self::SUFFIXES;
    }

    protected function isAccepted(ClassDeclaration $class): bool
    {
        return !$class->standsAlone() || [] !== $class->traits || [] !== $class->methods;
    }
}
