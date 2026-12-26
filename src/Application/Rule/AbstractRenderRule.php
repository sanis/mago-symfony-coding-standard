<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Syntax\CallExpression;
use Sanis\MagoSymfony\Application\Syntax\Calls;

/**
 * A rule about calls that render a Twig template.
 *
 * A call counts when its first argument is a string, or ends in one, that names
 * a `.twig` file. Method names such as `render` mean many other things too.
 */
abstract class AbstractRenderRule extends AbstractApplicationRule
{
    /** Method name to the position of the argument holding the variables, if it takes one. */
    private const METHODS = [
        'render' => 1,
        'renderView' => 1,
        'renderBlock' => 2,
        'renderBlockView' => 2,
        'stream' => 1,
        'display' => 1,
        'htmlTemplate' => null,
        'textTemplate' => null,
    ];

    final public function lint(LintContext $context): void
    {
        foreach (Calls::methods($context->file, $context->node, ...array_keys(self::METHODS)) as [$method, $call]) {
            $template = $call->getArgument(0, 'view', 'name', 'template')?->value;
            if (null === $template || 1 !== preg_match('~\.twig[\'"]$~', $context->file->getText($template))) {
                continue;
            }

            $this->checkRender($context, $call, self::METHODS[$method]);
        }
    }

    abstract protected function checkRender(LintContext $context, CallExpression $call, ?int $variables): void;
}
