<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Project\Check;

use Sanis\MagoSymfony\Project\CheckInterface;
use Sanis\MagoSymfony\Project\Finding;
use Sanis\MagoSymfony\Project\Project;

/**
 * "Use short and prefixed parameter names".
 *
 * A name with a dot is left alone: it has a prefix, or it sets a parameter of
 * the framework or a bundle, such as `router.request_context.host`.
 */
final class ParameterPrefixCheck implements CheckInterface
{
    public function id(): string
    {
        return 'parameter-prefix';
    }

    public function run(Project $project): iterable
    {
        foreach ($project->serviceFiles() as $file) {
            foreach ($project->sections($file) as [$keys, $section]) {
                foreach (array_keys(Project::map($section['parameters'] ?? null)) as $name) {
                    $name = (string) $name;
                    // The name a constant stands for is not known.
                    if (str_contains($name, '.') || str_starts_with($name, 'env(') || str_starts_with($name, '!php/')) {
                        continue;
                    }

                    yield Finding::note(
                        $file,
                        sprintf('Consider the "app." prefix for the parameter "%s".', $name),
                        $project->line($file, [...$keys, 'parameters', $name]),
                    );
                }
            }
        }
    }
}
