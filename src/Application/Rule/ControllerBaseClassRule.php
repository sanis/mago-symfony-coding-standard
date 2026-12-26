<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/**
 * "Make your controller extend the AbstractController base controller".
 *
 * A controller with another parent passes, as that one may extend it. So does
 * `#[AsController]`, which says the class does without on purpose.
 */
final class ControllerBaseClassRule extends AbstractClassRule
{
    protected function code(): string
    {
        return 'controller-base-class';
    }

    protected function name(): string
    {
        return 'Controller base class';
    }

    protected function message(): string
    {
        return 'A controller extends `AbstractController`.';
    }

    protected function check(LintContext $context, ClassDeclaration $class): void
    {
        if ($class->abstract || [] !== $class->parents || !$class->isController()) {
            return;
        }

        if (!$class->hasAttribute('Symfony\Component\HttpKernel\Attribute\AsController')) {
            $this->report($context, $class->nameSpan);
        }
    }
}
