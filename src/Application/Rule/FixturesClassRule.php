<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

/** `App\\DataFixtures\\*Fixtures` classes load fixtures. */
final class FixturesClassRule extends AbstractDirectoryRule
{
    public const SUFFIXES = ['Fixtures', 'Fixture'];

    protected function code(): string
    {
        return 'fixtures-class';
    }

    protected function name(): string
    {
        return 'Fixtures class';
    }

    protected function message(): string
    {
        return 'A fixtures class in `DataFixtures` extends `Fixture`.';
    }

    protected function directory(): string
    {
        return 'DataFixtures';
    }

    protected function suffixes(): array
    {
        return self::SUFFIXES;
    }
}
