<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Application\Syntax\ClassDeclaration;

/**
 * What the classes of one directory are, told by the end of their name.
 *
 * Other classes in the directory are helpers and are left alone. So is a class
 * with a parent: whether that parent does the job is in another file.
 */
abstract class AbstractDirectoryRule extends AbstractClassRule
{
    private const DIRECTORIES = [
        'Command',
        'Controller',
        'DataFixtures',
        'Entity',
        'EventSubscriber',
        'Form',
        'Migrations',
        'Repository',
        'Security',
        'Twig',
    ];

    /** A default directory: the first one the namespace names, under any root. */
    abstract protected function directory(): string;

    /** @return non-empty-list<string> the ends of the names this rule is about */
    abstract protected function suffixes(): array;

    /** Whether the class is registered or typed the way Symfony expects. */
    protected function isAccepted(ClassDeclaration $class): bool
    {
        return !$class->standsAlone();
    }

    final protected function check(LintContext $context, ClassDeclaration $class): void
    {
        $directory = current(array_intersect(explode('\\', $class->namespace), self::DIRECTORIES));
        if ($class->abstract || $class->isIn('Tests') || $directory !== $this->directory()) {
            return;
        }

        foreach ($this->suffixes() as $suffix) {
            if (str_ends_with($class->name, $suffix)) {
                if (!$this->isAccepted($class)) {
                    $this->report($context, $class->nameSpan);
                }

                return;
            }
        }
    }
}
