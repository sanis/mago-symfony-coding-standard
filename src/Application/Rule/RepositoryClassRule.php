<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

/** `App\\Repository\\*Repository` classes are Doctrine repositories. */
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
        return 'A repository in `Repository` extends `ServiceEntityRepository`.';
    }

    protected function directory(): string
    {
        return 'Repository';
    }

    protected function suffixes(): array
    {
        return self::SUFFIXES;
    }
}
