<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Project\Check;

use Sanis\MagoSymfony\Project\CheckInterface;
use Sanis\MagoSymfony\Project\Finding;
use Sanis\MagoSymfony\Project\Project;

/**
 * "Use attributes to configure routing": a route in YAML that points at a
 * controller of the application.
 *
 * Imports, routes without a controller and those of the framework and of
 * bundles stay in YAML.
 */
final class RouteAttributeCheck implements CheckInterface
{
    public function id(): string
    {
        return 'route-attribute';
    }

    public function run(Project $project): iterable
    {
        foreach ($project->routeFiles() as $file) {
            foreach ($project->sections($file) as [$keys, $section]) {
                foreach ($section as $name => $route) {
                    $route = Project::map($route);
                    $controller = $route['controller'] ?? Project::map($route['defaults'] ?? null)['_controller'] ?? null;
                    if (isset($route['resource']) || !is_string($controller)) {
                        continue;
                    }

                    if (null !== $project->classFile(ltrim(explode('::', $controller)[0], '\\'))) {
                        yield Finding::problem(
                            $file,
                            sprintf('Define the route "%s" with a #[Route] attribute on its controller.', $name),
                            $project->line($file, [...$keys, (string) $name]),
                        );
                    }
                }
            }
        }
    }
}
