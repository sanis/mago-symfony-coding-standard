<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Project\Check;

use Sanis\MagoSymfony\Project\CheckInterface;
use Sanis\MagoSymfony\Project\Finding;
use Sanis\MagoSymfony\Project\Project;

/**
 * "Use attributes to define the Doctrine entity mapping": mappings of another
 * type, and mapping files, for classes of the application.
 *
 * Attributes cannot be put on a vendor's class, so mapping one is left alone.
 */
final class DoctrineAttributeCheck implements CheckInterface
{
    private const MESSAGE = 'Define the Doctrine mapping with attributes';

    public function id(): string
    {
        return 'doctrine-attribute';
    }

    public function run(Project $project): iterable
    {
        yield from $this->mappings($project);
        yield from $this->mappingFiles($project);
    }

    /** @return iterable<Finding> */
    private function mappings(Project $project): iterable
    {
        foreach ($project->packageFiles() as $file) {
            foreach ($project->sections($file) as [$keys, $section]) {
                $orm = Project::map(Project::map($section['doctrine'] ?? null)['orm'] ?? null);
                $managers = [[[...$keys, 'doctrine', 'orm'], $orm]];
                foreach (Project::map($orm['entity_managers'] ?? null) as $name => $manager) {
                    $managers[] = [[...$keys, 'doctrine', 'orm', 'entity_managers', (string) $name], Project::map($manager)];
                }

                foreach ($managers as [$path, $manager]) {
                    foreach (Project::map($manager['mappings'] ?? null) as $name => $mapping) {
                        $mapping = Project::map($mapping);
                        $type = $mapping['type'] ?? null;
                        $prefix = $mapping['prefix'] ?? null;
                        if (!is_string($type) || 'attribute' === $type || str_starts_with($type, '%') || !is_string($prefix) || !$project->isApplicationNamespace($prefix)) {
                            continue;
                        }

                        yield Finding::problem(
                            $file,
                            sprintf('%s: "%s" has the type "%s".', self::MESSAGE, $name, $type),
                            $project->line($file, [...$path, 'mappings', (string) $name, 'type']),
                        );
                    }
                }
            }
        }
    }

    /** @return iterable<Finding> */
    private function mappingFiles(Project $project): iterable
    {
        foreach (array_unique([...$project->files($project->dir('config')), ...$project->files($project->dir('src'))]) as $file) {
            if (1 !== preg_match('~\.orm\.(xml|yml)$~', $file, $match)) {
                continue;
            }

            $pattern = 'xml' === $match[1]
                ? '~<(?:[\w-]+:)?(?:entity|mapped-superclass|embeddable)\b[^>]*?\sname\s*=\s*["\']\\\\?([\w\\\\]+)~'
                : '~^\\\\?([A-Za-z_][\w\\\\]*) *:~m';
            $content = (string) preg_replace('~<!--.*?-->~s', '', $project->read($file));
            if (1 === preg_match($pattern, $content, $class) && null !== $project->classFile($class[1])) {
                yield Finding::problem($file, sprintf('%s: this file maps %s.', self::MESSAGE, $class[1]));
            }
        }
    }
}
