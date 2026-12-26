<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Application\Syntax\Calls;
use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/**
 * "Use dependency injection to get services".
 *
 * A controller that declares `getSubscribedServices()`, or takes it from
 * `ServiceMethodsSubscriberTrait` or its older name, is a service subscriber,
 * which Symfony documents, and is left alone.
 */
final class ControllerContainerGetRule extends AbstractClassRule
{
    protected function code(): string
    {
        return 'controller-container-get';
    }

    protected function name(): string
    {
        return 'Services from the container in a controller';
    }

    protected function message(): string
    {
        return 'Get services through the constructor or the action\'s arguments, not from `$this->container`.';
    }

    protected function check(LintContext $context, ClassDeclaration $class): void
    {
        if (
            !$class->isController()
            || $class->hasMethod('getSubscribedServices')
            || $class->usesTrait(
                'Symfony\Contracts\Service\ServiceMethodsSubscriberTrait',
                'Symfony\Contracts\Service\ServiceSubscriberTrait',
            )
        ) {
            return;
        }

        foreach (Calls::methods($context->file, $class->node, 'get') as [, $call]) {
            $receiver = null === $call->receiver ? '' : $context->file->getText($call->receiver);
            if ('$this->container' === preg_replace('~\s+~', '', $receiver)) {
                $this->report($context, $call->node->span);
            }
        }
    }
}
