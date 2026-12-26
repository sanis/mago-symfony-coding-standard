<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

/** `App\\Form\\*Type` classes are form types. */
final class FormTypeClassRule extends AbstractDirectoryRule
{
    public const SUFFIXES = ['Type'];

    protected function code(): string
    {
        return 'form-type-class';
    }

    protected function name(): string
    {
        return 'Form type class';
    }

    protected function message(): string
    {
        return 'A form type in `Form` extends `AbstractType`.';
    }

    protected function directory(): string
    {
        return 'Form';
    }

    protected function suffixes(): array
    {
        return self::SUFFIXES;
    }
}
