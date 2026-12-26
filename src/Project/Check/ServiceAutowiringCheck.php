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
            if (true === ($defaults[$option] ?? null)) {
                continue;
            }

            foreach ($services as $id => $definition) {
                $definition = Project::map($definition);
                $resource = $definition['resource'] ?? null;
                if (
                    '_instanceof' !== $id
                    && is_string($resource)
                    // A library's own `src/` is not the application's.
                    && 1 !== preg_match('~(^|/)vendor/~', $resource)
                    && 1 === preg_match('~(^|/)'.preg_quote($project->dir('src'), '~').'(/|$)~', $resource)
                    && true !== ($definition[$option] ?? null)
                ) {
                    yield Finding::problem(
                        $file,
                        sprintf('Set "%s: true" under "services._defaults".', $option),
                        $project->line($file, ['services', '_defaults']),
                    );

                    break;
                }
            }
        }
    }
}
