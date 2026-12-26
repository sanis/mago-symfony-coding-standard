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
        'Symfony\Component\Form\AbstractType' => ['Type'],
        'Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository' => ['Repository'],
        'Symfony\Component\Security\Core\Authorization\Voter\Voter' => ['Voter'],
        'Doctrine\Bundle\FixturesBundle\Fixture' => ['Fixtures', 'Fixture'],
        'Twig\Extension\AbstractExtension' => ['Extension'],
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
        foreach ($class->parents as $parent) {
            if (isset(self::PARENTS[$parent])) {
                return self::PARENTS[$parent];
            }
        }

        // On a method, `#[AsCommand]` says nothing about the name of the class.
        if (in_array('Symfony\Component\Console\Attribute\AsCommand', $class->attributes, true)) {
            return ['Command'];
        }

        if ($class->isIn('EventSubscriber') && $class->implements('Symfony\Component\EventDispatcher\EventSubscriberInterface')) {
            return ['Subscriber'];
        }

        return [];
    }
}
