<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Syntax\CallExpression;
use Sanis\MagoSymfony\Application\Syntax\Calls;
use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/**
 * "Hard-code URLs in a functional test".
 *
 * Reports `request()`, `jsonRequest()` or `xmlHttpRequest()` whose whole URL
 * argument is generated from a route. One joined to other text, or built into a
 * variable first, is not followed.
 */
final class TestGeneratedUrlRule extends AbstractClassRule
{
    protected function code(): string
    {
        return 'test-generated-url';
    }

    protected function name(): string
    {
        return 'Generated URL in a functional test';
    }

    protected function message(): string
    {
        return 'Write the URL out in a functional test, so that a changed route makes it fail.';
    }

    protected function check(LintContext $context, ClassDeclaration $class): void
    {
        if (!$class->isIn('Tests') && !$class->extends('Symfony\Bundle\FrameworkBundle\Test\WebTestCase')) {
            return;
        }

        $file = $context->file;
        foreach (Calls::methods($file, $class->node, 'request', 'jsonRequest', 'xmlHttpRequest') as [, $call]) {
            $url = $call->getArgument(1, 'uri')?->value;
            if (null === $url) {
                continue;
            }

            $generator = CallExpression::fromExpression($file, $url);
            if (in_array($generator?->getName($file), ['generate', 'generateUrl'], true)) {
                $this->report($context, $url->span);
            }
        }
    }
}
