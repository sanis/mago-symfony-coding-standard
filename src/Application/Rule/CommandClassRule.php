<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/**
 * `App\\Command\\*Command` classes that can be run are console commands, invokable
 * ones too. A class with neither `__invoke` nor `execute` is taken to be a
 * message of the command bus kind, and left alone.
 */
final class CommandClassRule extends AbstractDirectoryRule
{
    public const SUFFIXES = ['Command'];

    protected function code(): string
    {
        return 'command-class';
    }

    protected function name(): string
    {
        return 'Command class';
    }

    protected function message(): string
    {
        return 'A console command in `Command` has `#[AsCommand]` or extends `Command`.';
    }

    protected function directory(): string
    {
        return 'Command';
    }

    protected function suffixes(): array
    {
        return self::SUFFIXES;
    }

    protected function isAccepted(ClassDeclaration $class): bool
    {
        return (
            [] !== $class->parents
                || $class->hasAttribute('Symfony\Component\Console\Attribute\AsCommand')
                || !$class->hasMethod('__invoke')
                && !$class->hasMethod('execute')
        );
    }
}
