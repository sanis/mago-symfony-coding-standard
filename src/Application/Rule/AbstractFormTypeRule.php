<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/** A rule about what form types do. */
abstract class AbstractFormTypeRule extends AbstractClassRule
{
    final protected function check(LintContext $context, ClassDeclaration $class): void
    {
        $isFormType =
            $class->extends('Symfony\Component\Form\AbstractType', 'Symfony\Component\Form\Flow\AbstractFlowType')
            || $class->implements('Symfony\Component\Form\FormTypeInterface')
            || (str_ends_with($class->name, 'Type') && ($class->hasMethod('buildForm') || $class->hasMethod('buildFormFlow')));

        if ($isFormType) {
            $this->checkFormType($context, $class);
        }
    }

    abstract protected function checkFormType(LintContext $context, ClassDeclaration $class): void;
}
