<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony;

use Mago\Sdk\Extension;
use Mago\Sdk\Linter\Rule;

/**
 * The Symfony coding standard rules Mago does not have itself.
 */
final class SymfonyExtension
{
    public const VERSION = '0.1.0';

    private function __construct()
    {
    }

    public static function create(): Extension
    {
        return new Extension(
            identifier: 'symfony/coding-standard',
            name: 'Symfony coding standard',
            version: self::VERSION,
            linterRules: self::rules(),
        );
    }

    /**
     * Every class in `Rule/`, so that adding a rule touches no shared list,
     * in the order their fixes have precedence.
     *
     * @return list<Rule>
     */
    public static function rules(): array
    {
        $files = glob(__DIR__.'/Rule/*Rule.php');
        $rules = [];
        foreach (false === $files ? [] : $files as $file) {
            /** @var class-string<Rule> $class */
            $class = __NAMESPACE__.'\\Rule\\'.basename($file, '.php');
            $rules[] = new $class();
        }

        usort($rules, static fn (Rule $a, Rule $b): int => FixerPriority::of($b->getDefinition()->code) <=> FixerPriority::of($a->getDefinition()->code));

        return $rules;
    }
}
