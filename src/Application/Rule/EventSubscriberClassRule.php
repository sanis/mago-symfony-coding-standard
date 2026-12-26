<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/** `App\\EventSubscriber\\*Subscriber` classes subscribe to events. */
final class EventSubscriberClassRule extends AbstractDirectoryRule
{
    public const SUFFIXES = ['Subscriber'];

    protected function code(): string
    {
        return 'event-subscriber-class';
    }

    protected function name(): string
    {
        return 'Event subscriber class';
    }

    protected function message(): string
    {
        return 'A subscriber in `EventSubscriber` implements `EventSubscriberInterface`, or listens with an attribute such as `#[AsEventListener]`.';
    }

    protected function directory(): string
    {
        return 'EventSubscriber';
    }

    protected function suffixes(): array
    {
        return self::SUFFIXES;
    }

    protected function isAccepted(ClassDeclaration $class): bool
    {
        return !$class->standsAlone()
            || $class->hasAttribute(
                'Symfony\Component\EventDispatcher\Attribute\AsEventListener',
                'Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener',
                'Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener',
                'Symfony\Component\Workflow\Attribute\AsAnnounceListener',
                'Symfony\Component\Workflow\Attribute\AsCompletedListener',
                'Symfony\Component\Workflow\Attribute\AsEnterListener',
                'Symfony\Component\Workflow\Attribute\AsEnteredListener',
                'Symfony\Component\Workflow\Attribute\AsGuardListener',
                'Symfony\Component\Workflow\Attribute\AsLeaveListener',
                'Symfony\Component\Workflow\Attribute\AsTransitionListener',
            );
    }
}
