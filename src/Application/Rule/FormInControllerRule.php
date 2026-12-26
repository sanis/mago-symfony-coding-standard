<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Application\Syntax\Calls;
use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/** "Define your forms as PHP classes". */
final class FormInControllerRule extends AbstractClassRule
{
    protected function code(): string
    {
        return 'form-in-controller';
    }

    protected function name(): string
    {
        return 'Form built in a controller';
    }

    protected function message(): string
    {
        return 'Define the form as a class and create it with `createForm()`.';
    }

    protected function check(LintContext $context, ClassDeclaration $class): void
    {
        if (!$class->isController()) {
            return;
        }

        foreach (Calls::methods($context->file, $class->node, 'createFormBuilder', 'createFormFlowBuilder') as [, $call]) {
            $this->report($context, $call->node->span);
        }
    }
}
