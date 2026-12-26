<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Project\Check;

use Sanis\MagoSymfony\Project\CheckInterface;
use Sanis\MagoSymfony\Project\Finding;
use Sanis\MagoSymfony\Project\Project;

/**
 * "Use the default directory structure", as far as every application needs it.
 *
 * `templates/`, `translations/`, `assets/` and the like are only there when an
 * application has something to put in them.
 */
final class LayoutCheck implements CheckInterface
{
    public function id(): string
    {
        return 'layout';
    }

    public function run(Project $project): iterable
    {
        foreach ([$project->dir('bin').'/console', $project->dir('public').'/index.php', $project->dir('src').'/Kernel.php'] as $file) {
            if (!$project->isFile($file)) {
                yield Finding::problem($file, 'This file of the default directory structure is missing.');
            }
        }

        $config = $project->dir('config');
        if (!$project->isDirectory($config)) {
            yield Finding::problem($config.'/', 'This directory of the default directory structure is missing.');
        }
    }
}
