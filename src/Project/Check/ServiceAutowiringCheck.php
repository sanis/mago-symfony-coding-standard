<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Project\Check;

use Sanis\MagoSymfony\Project\CheckInterface;
use Sanis\MagoSymfony\Project\Finding;
use Sanis\MagoSymfony\Project\Project;

/**
 * "Use autowiring to automate the configuration of application services", with
 * the autoconfiguration the page pairs it with.
 *
 * Only a `services.yaml` that registers the application's classes is held to it:
 * that may be done in PHP, and then the YAML file has no say.
 */
final class ServiceAutowiringCheck implements CheckInterface
{
    public function id(): string
    {
        return 'service-autowiring';
    }

    public function run(Project $project): iterable
    {
        $file = $project->dir('config').'/services.yaml';
        if (!$project->isFile($file)) {
            return;
        }

        $services = Project::map($project->sections($file)[0][1]['services'] ?? null);
        $defaults = Project::map($services['_defaults'] ?? null);
        foreach (['autowire', 'autoconfigure'] as $option) {
            $leftToDefaults = false;
            foreach ($services as $id => $definition) {
                $definition = Project::map($definition);
                $resource = $definition['resource'] ?? null;
                if (
                    !is_string($resource)
                    || !self::isInSource($project, $resource)
                    || true === ($definition[$option] ?? $defaults[$option] ?? null)
                ) {
                    continue;
                }

                if (!isset($definition[$option])) {
                    $leftToDefaults = true;

                    continue;
                }

                yield Finding::problem(
                    $file,
                    sprintf('Set "%s: true" for "%s".', $option, $id),
                    $project->line($file, ['services', (string) $id, $option]),
                );
            }

            if ($leftToDefaults) {
                yield Finding::problem(
                    $file,
                    sprintf('Set "%s: true" under "services._defaults".', $option),
                    $project->line($file, ['services', '_defaults']),
                );
            }
        }
    }

    /** A resource is relative to the directory of its file, unless it names the project's. */
    private static function isInSource(Project $project, string $resource): bool
    {
        $root = '%kernel.project_dir%/';
        $path = str_starts_with($resource, $root)
            ? substr($resource, strlen($root))
            : $project->dir('config').'/'.$resource;

        $names = [];
        foreach (explode('/', $path) as $name) {
            if ('..' === $name && [] !== $names && '..' !== $names[count($names) - 1]) {
                array_pop($names);
            } elseif ('' !== $name && '.' !== $name) {
                $names[] = $name;
            }
        }

        return str_starts_with(implode('/', $names).'/', $project->dir('src').'/');
    }
}
