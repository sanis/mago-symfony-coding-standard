<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Project\Check;

use Sanis\MagoSymfony\Project\CheckInterface;
use Sanis\MagoSymfony\Project\Finding;
use Sanis\MagoSymfony\Project\Project;

/**
 * "Use the `auto` password hasher".
 *
 * A hasher of your own (`id`), an algorithm from the environment and an old
 * hasher that another one migrates from are left alone, as are the cheap ones of
 * `when@test`.
 */
final class PasswordHasherCheck implements CheckInterface
{
    public function id(): string
    {
        return 'password-hasher';
    }

    public function run(Project $project): iterable
    {
        $hashers = [];
        $migratedFrom = [];
        foreach ($project->packageFiles() as $file) {
            foreach ($project->sections($file) as [$keys, $section]) {
                // `encoders` is what Symfony 5 called them.
                foreach (['password_hashers', 'encoders'] as $option) {
                    foreach (Project::map(Project::map($section['security'] ?? null)[$option] ?? null) as $name => $config) {
                        $hashers[] = [$file, [...$keys, 'security', $option, (string) $name], (string) $name, $config];
                        foreach ((array) (Project::map($config)['migrate_from'] ?? []) as $old) {
                            $migratedFrom[] = $old;
                        }
                    }
                }
            }
        }

        foreach ($hashers as [$file, $keys, $name, $config]) {
            $algorithm = is_string($config) ? $config : Project::map($config)['algorithm'] ?? null;
            if (
                !is_string($algorithm)
                || 'auto' === $algorithm
                || str_starts_with($algorithm, '%')
                || isset(Project::map($config)['id'])
                || in_array($name, $migratedFrom, true)
            ) {
                continue;
            }

            yield Finding::problem(
                $file,
                sprintf('Use the "auto" password hasher, not "%s", for "%s".', $algorithm, $name),
                $project->line($file, $keys),
            );
        }
    }
}
