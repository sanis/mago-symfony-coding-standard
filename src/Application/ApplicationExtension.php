<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application;

use Mago\Sdk\Extension;
use Mago\Sdk\Linter\Rule;
use Sanis\MagoSymfony\SymfonyExtension;

/**
 * The checks of Symfony's best practices and of an application's directories.
 *
 * It is an extension of its own, so that the coding standard preset, which also
 * fits libraries and bundles, never loads them.
 */
final class ApplicationExtension
{
    private function __construct()
    {
    }

    public static function create(): Extension
    {
        return new Extension(
            identifier: 'symfony/application',
            name: 'Symfony application',
            version: SymfonyExtension::VERSION,
            linterRules: self::rules(),
        );
    }

    /**
     * Every `*Rule.php` class in `Rule/`, so that adding a rule touches no shared list.
     *
     * @return list<Rule>
     */
    public static function rules(): array
    {
        $files = glob(__DIR__.'/Rule/*Rule.php');
        $rules = [];
        foreach (false === $files ? [] : $files as $file) {
            $name = basename($file, '.php');
            if (str_starts_with($name, 'Abstract')) {
                continue;
            }

            /** @var class-string<Rule> $class */
            $class = __NAMESPACE__.'\\Rule\\'.$name;
            $rules[] = new $class();
        }

        return $rules;
    }
}
