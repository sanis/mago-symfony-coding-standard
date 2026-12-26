<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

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
        return 'A form type in `Form` extends `AbstractType` or has `#[AsFormType]`.';
    }

    protected function directory(): string
    {
        return 'Form';
    }

    protected function suffixes(): array
    {
        return self::SUFFIXES;
    }

    protected function isAccepted(ClassDeclaration $class): bool
    {
        return !$class->standsAlone() || $class->hasAttribute('Symfony\Component\Form\Attribute\AsFormType');
    }
}
