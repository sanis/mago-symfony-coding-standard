<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

/** `App\\Security\\*Voter` classes are security voters. */
final class VoterClassRule extends AbstractDirectoryRule
{
    public const SUFFIXES = ['Voter'];

    protected function code(): string
    {
        return 'voter-class';
    }

    protected function name(): string
    {
        return 'Voter class';
    }

    protected function message(): string
    {
        return 'A voter in `Security` extends `Voter`.';
    }

    protected function directory(): string
    {
        return 'Security';
    }

    protected function suffixes(): array
    {
        return self::SUFFIXES;
    }
}
