<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Project\Check;

use Sanis\MagoSymfony\Project\CheckInterface;
use Sanis\MagoSymfony\Project\Finding;
use Sanis\MagoSymfony\Project\Project;

/** "Use snake case for template names", for the files and directories under `templates/`. */
final class TemplateNameCheck implements CheckInterface
{
    /**
     * Directories whose names Symfony and its bundles prescribe: overrides of
     * bundle templates, UX components, named like their class, and UX Turbo
     * broadcasts, named like the entity.
     */
    private const PRESCRIBED = ['bundles', 'components', 'broadcast'];

    public function id(): string
    {
        return 'template-name';
    }

    public function run(Project $project): iterable
    {
        $prescribed = [...self::PRESCRIBED, ...self::componentDirectories($project)];
        $reported = [];
        foreach ($project->files('templates') as $file) {
            if (!str_ends_with($file, '.twig') || self::isUnder(substr($file, strlen('templates/')), $prescribed)) {
                continue;
            }

            $path = 'templates';
            foreach (explode('/', substr($file, strlen('templates/'))) as $name) {
                $path .= '/'.$name;
                // The same characters as `symfony-app/template-name` rejects.
                if (1 === preg_match('~[A-Z -]~', $name)) {
                    $reported[$path] = true;

                    break;
                }
            }
        }

        foreach (array_keys($reported) as $path) {
            yield Finding::problem($path, 'Name templates and their directories in snake_case.');
        }
    }

    /** @return list<string> where `twig_component.yaml` says components keep their templates */
    private static function componentDirectories(Project $project): array
    {
        $directories = [];
        foreach ($project->packageFiles() as $file) {
            foreach ($project->sections($file) as [, $section]) {
                $config = Project::map($section['twig_component'] ?? null);
                $directories[] = $config['anonymous_template_directory'] ?? null;
                foreach (Project::map($config['defaults'] ?? null) as $default) {
                    $directories[] = is_array($default) ? $default['template_directory'] ?? null : $default;
                }
            }
        }

        return array_values(array_filter($directories, 'is_string'));
    }

    /** @param list<string> $directories */
    private static function isUnder(string $template, array $directories): bool
    {
        foreach ($directories as $directory) {
            if (str_starts_with($template, trim($directory, '/').'/')) {
                return true;
            }
        }

        return false;
    }
}
