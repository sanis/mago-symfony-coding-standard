<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony;

use Mago\Sdk\Extension;

/**
 * The extensions of other packages that run in this package's workers. Each file
 * of `config/companions/` asks for one with a variable, so a package that is only
 * installed adds nothing: its rules would run without the settings of that file,
 * and a project may give it a host of its own.
 */
final class Companions
{
    /** By variable, the class that creates the extension. Named as strings: neither package is a dependency. */
    private const EXTENSIONS = [
        'COMPANION_MAGO_SYMFONY' => 'MagoSymfony\SymfonyExtension',
        'COMPANION_MAGO_PHPUNIT' => 'MagoPHPUnit\PHPUnitExtension',
    ];

    /**
     * @param array<array-key, string> $environment
     * @param array<string, string>    $classes     by variable
     *
     * @return list<Extension> those that are asked for and installed
     */
    public static function extensions(array $environment, array $classes = self::EXTENSIONS): array
    {
        $extensions = [];
        foreach ($classes as $variable => $class) {
            if ('true' === ($environment[$variable] ?? null) && class_exists($class)) {
                $extensions[] = $class::create();
            }
        }

        return $extensions;
    }
}
