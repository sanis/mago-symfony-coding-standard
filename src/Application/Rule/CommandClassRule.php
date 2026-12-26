<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/** `App\\Command\\*Command` classes are console commands, invokable ones too. */
final class CommandClassRule extends AbstractDirectoryRule
{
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
        return ['Command'];
    }

    protected function isAccepted(ClassDeclaration $class): bool
    {
        return [] !== $class->parents || $class->hasAttribute('Symfony\Component\Console\Attribute\AsCommand');
    }
}
