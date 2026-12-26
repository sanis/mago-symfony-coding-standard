<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Syntax\CallExpression;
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
 * `buildFormFlow()` adds to its own builder every time: one added in a closure,
 * another method, a branch or a loop may be missing from a form, and one of a
 * child builder has no property on this object.
 */
final class FormFieldConstraintRule extends AbstractFormTypeRule
{
    /** What may run a call never, or more than once. */
    private const NOT_ALWAYS_RUN = [
        NodeKind::Closure,
        NodeKind::ArrowFunction,
        NodeKind::If,
        NodeKind::Switch,
        NodeKind::Match,
        NodeKind::Conditional,
        NodeKind::Binary,
        NodeKind::For,
        NodeKind::Foreach,
        NodeKind::While,
        NodeKind::DoWhile,
    ];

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
            if (!$this->isFieldOfEveryForm($file, $call->node) || null === $options || !Calls::isArray($options) || Calls::unpacks($file, $options)) {
                continue;
            }

            $entries = Calls::entries($file, $options);
            $mapped = $entries['mapped'][1] ?? null;
            if (isset($entries['constraints']) && (null === $mapped || 'true' === strtolower($file->getText($mapped)))) {
                $this->report($context, $entries['constraints'][0]->span);
            }
        }
    }

    /** Whether `buildForm()` or `buildFormFlow()` always adds this field, to no child builder. */
    private function isFieldOfEveryForm(SourceFile $file, Node $call): bool
    {
        if ($this->isOnChildBuilder($file, $call)) {
            return false;
        }

        $inner = $call;
        foreach ($file->getAncestors($call) as $node) {
            if (
                in_array($node->kind, self::NOT_ALWAYS_RUN, true)
                || NodeKind::ArgumentList === $inner->kind
                && $this->isOnChildBuilder($file, $node)
            ) {
                return false;
            }

            $inner = $node;
            if (NodeKind::Method !== $node->kind) {
                continue;
            }

            foreach ($file->getChildren($node) as $part) {
                if (NodeKind::LocalIdentifier === $part->kind) {
                    return in_array(strtolower($file->getText($part)), ['buildform', 'buildformflow'], true);
                }
            }
        }

        return false;
    }

    /** Whether a call is made on what `create()` or `get()` returned. */
    private function isOnChildBuilder(SourceFile $file, Node $node): bool
    {
        $call = CallExpression::fromExpression($file, $node);
        while (null !== $call?->receiver) {
            $call = CallExpression::fromExpression($file, $call->receiver);
            if (in_array(strtolower($call?->getName($file) ?? ''), ['create', 'get'], true)) {
                return true;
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
