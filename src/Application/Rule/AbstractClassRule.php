<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/** A rule about the classes of a file, one at a time. */
abstract class AbstractClassRule extends AbstractApplicationRule
{
    final public function lint(LintContext $context): void
    {
        foreach (ClassDeclaration::all($context->file) as $class) {
            $context->cancellation->throwIfCancelled();
            $this->check($context, $class);
        }
    }

    abstract protected function check(LintContext $context, ClassDeclaration $class): void;
}
