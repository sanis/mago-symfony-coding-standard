<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Project\Check;

use Sanis\MagoSymfony\Project\CheckInterface;
use Sanis\MagoSymfony\Project\Finding;
use Sanis\MagoSymfony\Project\Project;

/** "Services should be private whenever possible". */
final class PublicServiceCheck implements CheckInterface
{
    public function id(): string
    {
        return 'public-service';
    }

    public function run(Project $project): iterable
    {
        foreach ($project->serviceFiles() as $file) {
            foreach ($project->sections($file) as [$keys, $section]) {
                $services = Project::map($section['services'] ?? null);
                $groups = [
                    [[...$keys, 'services'], $services],
                    [[...$keys, 'services', '_instanceof'], Project::map($services['_instanceof'] ?? null)],
                ];
                foreach ($groups as [$path, $definitions]) {
                    foreach ($definitions as $id => $definition) {
                        if (true === (Project::map($definition)['public'] ?? null)) {
                            yield Finding::note(
                                $file,
                                sprintf('Keep services private whenever possible: "%s" is public.', $id),
                                $project->line($file, [...$path, (string) $id, 'public']),
                            );
                        }
                    }
                }
            }
        }
    }
}
