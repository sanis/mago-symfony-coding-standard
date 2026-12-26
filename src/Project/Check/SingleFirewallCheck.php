<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Project\Check;

use Sanis\MagoSymfony\Project\CheckInterface;
use Sanis\MagoSymfony\Project\Finding;
use Sanis\MagoSymfony\Project\Project;

/**
 * "Define a single firewall". Two authentication systems, say for a site and an
 * API, are a reason for two, so this is advice.
 *
 * `dev` and firewalls without security authenticate nobody and do not count.
 */
final class SingleFirewallCheck implements CheckInterface
{
    public function id(): string
    {
        return 'single-firewall';
    }

    public function run(Project $project): iterable
    {
        $firewalls = [];
        foreach ($project->packageFiles() as $file) {
            foreach ($project->sections($file) as [$keys, $section]) {
                foreach (Project::map(Project::map($section['security'] ?? null)['firewalls'] ?? null) as $name => $firewall) {
                    if ('dev' !== $name && false !== (Project::map($firewall)['security'] ?? null)) {
                        $firewalls[$name] ??= [$file, [...$keys, 'security', 'firewalls', (string) $name]];
                    }
                }
            }
        }

        if (count($firewalls) < 2) {
            return;
        }

        [$file, $keys] = array_values($firewalls)[1];

        yield Finding::note(
            $file,
            sprintf('Consider a single firewall: there are %s.', implode(', ', array_keys($firewalls))),
            $project->line($file, $keys),
        );
    }
}
