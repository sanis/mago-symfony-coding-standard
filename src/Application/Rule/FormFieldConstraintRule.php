<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Application\Syntax\Calls;
use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/**
 * "Define validation constraints on the underlying object".
 *
 * Only where there is an object to put them on: the form type sets `data_class`
 * and the field is mapped to it. Only fields that `buildForm()` or
 * `buildFormFlow()` adds itself: one added in a closure or another method may
 * exist for some submissions only.
 */
final class FormFieldConstraintRule extends AbstractFormTypeRule
{
    protected function code(): string
    {
        return 'form-field-constraint';
    }

    protected function name(): string
    {
        return 'Constraint on a form field';
    }

    protected function message(): string
    {
        return 'Put the constraint on the property of the `data_class`, not on the form field.';
    }

    protected function checkFormType(LintContext $context, ClassDeclaration $class): void
    {
        $file = $context->file;
        if (!$this->setsDataClass($file, $class->node)) {
            return;
        }

        foreach (Calls::methods($file, $class->node, 'add', 'create') as [, $call]) {
            $options = $call->getArgument(2, 'options')?->value;
            if (!$this->isInBuildMethod($file, $call->node) || null === $options || !Calls::isArray($options) || Calls::unpacks($file, $options)) {
                continue;
            }

            $entries = Calls::entries($file, $options);
            $mapped = $entries['mapped'][1] ?? null;
            if (isset($entries['constraints']) && (null === $mapped || 'true' === strtolower($file->getText($mapped)))) {
                $this->report($context, $entries['constraints'][0]->span);
            }
        }
    }

    /** Whether the nearest function around a node is `buildForm()` or `buildFormFlow()`. */
    private function isInBuildMethod(SourceFile $file, Node $node): bool
    {
        foreach ($file->getAncestors($node) as $ancestor) {
            if (NodeKind::Closure === $ancestor->kind || NodeKind::ArrowFunction === $ancestor->kind) {
                return false;
            }

            if (NodeKind::Method !== $ancestor->kind) {
                continue;
            }

            foreach ($file->getChildren($ancestor) as $part) {
                if (NodeKind::LocalIdentifier === $part->kind) {
                    return in_array(strtolower($file->getText($part)), ['buildform', 'buildformflow'], true);
                }
            }
        }

        return false;
    }

    /** Through `setDefaults(['data_class' => ...])` or `setDefault('data_class', ...)`. */
    private function setsDataClass(SourceFile $file, Node $class): bool
    {
        foreach (Calls::methods($file, $class, 'setDefaults', 'setDefault') as [$name, $call]) {
            $first = $call->getArgument(0, 'defaults', 'option')?->value;
            if (null === $first) {
                continue;
            }

            if ('setDefault' === $name) {
                $value = 'data_class' === Calls::string($file, $first) ? $call->getArgument(1, 'value')?->value : null;
            } else {
                $value = Calls::isArray($first) ? Calls::entries($file, $first)['data_class'][1] ?? null : null;
            }

            if (null !== $value && 'null' !== strtolower($file->getText($value))) {
                return true;
            }
        }

        return false;
    }
}
