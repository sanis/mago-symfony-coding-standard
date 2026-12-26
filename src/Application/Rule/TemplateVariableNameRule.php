<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Syntax\CallExpression;
use Sanis\MagoSymfony\Application\Syntax\Calls;

/**
 * "Use snake case for variables", where PHP passes them to a template.
 *
 * Variables a template sets itself are for `mago twig:lint` and its
 * `variable-name` rule.
 */
final class TemplateVariableNameRule extends AbstractRenderRule
{
    protected function code(): string
    {
        return 'template-variable-name';
    }

    protected function name(): string
    {
        return 'Template variable name';
    }

    protected function message(): string
    {
        return 'Pass variables to templates in snake_case.';
    }

    protected function checkRender(LintContext $context, CallExpression $call, ?int $variables): void
    {
        if (null === $variables) {
            return;
        }

        $array = $call->getArgument($variables, 'parameters', 'context')?->value;
        if (null === $array || !Calls::isArray($array)) {
            return;
        }

        foreach (Calls::entries($context->file, $array) as $name => [$key]) {
            if (1 === preg_match('~[A-Z]~', (string) $name)) {
                $this->report($context, $key->span);
            }
        }
    }
}
