<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/** "Don't create any bundle to organize your application logic". */
final class ApplicationBundleRule extends AbstractClassRule
{
    protected function code(): string
    {
        return 'application-bundle';
    }

    protected function name(): string
    {
        return 'Bundle in an application';
    }

    protected function message(): string
    {
        return 'Organize application code with namespaces, not with bundles.';
    }

    protected function check(LintContext $context, ClassDeclaration $class): void
    {
        if ($class->isIn('Tests')) {
            return;
        }

        if (
            $class->extends('Symfony\Component\HttpKernel\Bundle\Bundle', 'Symfony\Component\HttpKernel\Bundle\AbstractBundle')
            || $class->implements('Symfony\Component\HttpKernel\Bundle\BundleInterface')
        ) {
            $this->report($context, $class->nameSpan);
        }
    }
}
