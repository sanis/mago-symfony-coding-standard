<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Syntax\CallExpression;
use Sanis\MagoSymfony\Application\Syntax\Calls;

/**
 * "Use snake case for template names", where PHP names a template.
 *
 * Templates of bundles, their overrides in `bundles/`, and UX components, which
 * are named like their class, keep their names.
 */
final class TemplateNameRule extends AbstractRenderRule
{
    protected function code(): string
    {
        return 'template-name';
    }

    protected function name(): string
    {
        return 'Template name';
    }

    protected function message(): string
    {
        return 'Name templates and their directories in snake_case.';
    }

    protected function checkRender(LintContext $context, CallExpression $call, ?int $variables): void
    {
        $argument = $call->getArgument(0, 'view', 'name', 'template')?->value;
        $template = Calls::string($context->file, $argument);
        if (null === $argument || null === $template || 1 === preg_match('~^(@|bundles/|components/)~', $template)) {
            return;
        }

        if (1 === preg_match('~[A-Z -]~', $template)) {
            $this->report($context, $argument->span);
        }
    }
}
