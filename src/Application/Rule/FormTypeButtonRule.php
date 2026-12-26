<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Application\Syntax\Calls;
use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/**
 * "Add form buttons in templates".
 *
 * Buttons added in a controller, which the page asks for when a form has more
 * than one, are not looked at.
 */
final class FormTypeButtonRule extends AbstractFormTypeRule
{
    private const BUTTONS = [
        'Symfony\Component\Form\Extension\Core\Type\ButtonType',
        'Symfony\Component\Form\Extension\Core\Type\ResetType',
        'Symfony\Component\Form\Extension\Core\Type\SubmitType',
    ];

    protected function code(): string
    {
        return 'form-type-button';
    }

    protected function name(): string
    {
        return 'Button in a form type';
    }

    protected function message(): string
    {
        return 'Add form buttons in the template, not in the form type.';
    }

    protected function checkFormType(LintContext $context, ClassDeclaration $class): void
    {
        foreach (Calls::methods($context->file, $class->node, 'add', 'create') as [, $call]) {
            $type = $call->getArgument(1, 'type')?->value;
            if (null === $type || !str_ends_with($context->file->getText($type), '::class')) {
                continue;
            }

            if (in_array(ltrim($context->file->getResolvedName($type)->name ?? '', '\\'), self::BUTTONS, true)) {
                $this->report($context, $type->span);
            }
        }
    }
}
