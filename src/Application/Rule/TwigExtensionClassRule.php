<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/** `App\\Twig\\*Extension` classes add to Twig, unless they are Twig or Live Components. */
final class TwigExtensionClassRule extends AbstractDirectoryRule
{
    public const SUFFIXES = ['Extension'];

    protected function code(): string
    {
        return 'twig-extension-class';
    }

    protected function name(): string
    {
        return 'Twig extension class';
    }

    protected function message(): string
    {
        return 'A Twig extension in `Twig` extends `AbstractExtension` or has `#[AsTwigFunction]`, `#[AsTwigFilter]` or `#[AsTwigTest]`.';
    }

    protected function directory(): string
    {
        return 'Twig';
    }

    protected function suffixes(): array
    {
        return self::SUFFIXES;
    }

    protected function isAccepted(ClassDeclaration $class): bool
    {
        return !$class->standsAlone()
            || $class->hasAttribute(
                'Twig\Attribute\AsTwigFilter',
                'Twig\Attribute\AsTwigFunction',
                'Twig\Attribute\AsTwigTest',
                'Symfony\UX\TwigComponent\Attribute\AsTwigComponent',
                'Symfony\UX\LiveComponent\Attribute\AsLiveComponent',
            );
    }
}
