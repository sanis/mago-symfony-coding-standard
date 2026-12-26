<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

/** "Use attributes to configure routing, caching and security". */
final class ControllerAnnotationRule extends AbstractAnnotationRule
{
    private const ANNOTATIONS = [
        'sensio\bundle\frameworkextrabundle\configuration\cache',
        'sensio\bundle\frameworkextrabundle\configuration\isgranted',
        'sensio\bundle\frameworkextrabundle\configuration\method',
        'sensio\bundle\frameworkextrabundle\configuration\route',
        'sensio\bundle\frameworkextrabundle\configuration\security',
        'symfony\component\httpkernel\attribute\cache',
        'symfony\component\routing\annotation\route',
        'symfony\component\routing\attribute\route',
        'symfony\component\security\http\attribute\isgranted',
    ];

    protected function code(): string
    {
        return 'controller-annotation';
    }

    protected function name(): string
    {
        return 'Routing, caching or security annotation';
    }

    protected function message(): string
    {
        return 'Configure routing, caching and security with attributes, not annotations.';
    }

    protected function isAnnotation(string $class): bool
    {
        return in_array($class, self::ANNOTATIONS, true);
    }
}
