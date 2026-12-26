<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Reporting\Issue;
use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/**
 * The reverse of the directory rules: what a class declares tells how its name
 * ends. Controllers are left alone, as invokable ones often have no suffix.
 */
final class ClassNameSuffixRule extends AbstractClassRule
{
    private const PARENTS = [
        'Symfony\Component\Form\AbstractType' => FormTypeClassRule::SUFFIXES,
        'Symfony\Component\Form\Flow\AbstractFlowType' => FormTypeClassRule::SUFFIXES,
        'Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository' => RepositoryClassRule::SUFFIXES,
        'Symfony\Component\Security\Core\Authorization\Voter\Voter' => VoterClassRule::SUFFIXES,
        'Doctrine\Bundle\FixturesBundle\Fixture' => FixturesClassRule::SUFFIXES,
        'Twig\Extension\AbstractExtension' => TwigExtensionClassRule::SUFFIXES,
    ];

    protected function code(): string
    {
        return 'class-name-suffix';
    }

    protected function name(): string
    {
        return 'Class name suffix';
    }

    protected function message(): string
    {
        return 'The name of a form type, repository, voter, fixture, command, subscriber or Twig extension says which it is.';
    }

    protected function check(LintContext $context, ClassDeclaration $class): void
    {
        if ($class->abstract || $class->isIn('Tests')) {
            return;
        }

        $suffixes = self::suffixes($class);
        foreach ($suffixes as $suffix) {
            if (str_ends_with($class->name, $suffix)) {
                return;
            }
        }

        if ([] !== $suffixes) {
            $context->report(Issue::new(sprintf('End the name of this class in `%s`.', $suffixes[0]), $class->nameSpan));
        }
    }

    /** @return list<string> the ends the name may have, none when anything goes */
    private static function suffixes(ClassDeclaration $class): array
    {
        if ($class->hasAttribute(
            'Symfony\UX\Autocomplete\Form\AsAutocompleteField',
            'Symfony\UX\Autocomplete\Form\AsEntityAutocompleteField',
        )) {
            return [];
        }

        foreach ($class->parents as $parent) {
            if (isset(self::PARENTS[$parent])) {
                return self::PARENTS[$parent];
            }
        }

        // On a method, `#[AsCommand]` says nothing about the name of the class,
        // and on the class of such methods it only groups them.
        $command = 'Symfony\Component\Console\Attribute\AsCommand';
        if (in_array($command, $class->attributes, true) && !in_array($command, $class->methodAttributes, true)) {
            return CommandClassRule::SUFFIXES;
        }

        if ($class->isIn('EventSubscriber') && $class->implements('Symfony\Component\EventDispatcher\EventSubscriberInterface')) {
            return EventSubscriberClassRule::SUFFIXES;
        }

        return [];
    }
}
