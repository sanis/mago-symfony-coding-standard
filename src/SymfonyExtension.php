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

    /** @param array<class-string, array<string, bool>> $options see {@see Options} */
    public static function create(array $options = []): Extension
    {
        return new Extension(
            identifier: 'symfony/coding-standard',
            name: 'Symfony coding standard',
            version: self::VERSION,
            linterRules: self::rules($options),
        );
    }

    /**
     * Every class in `Rule/`, found by itself, in the order their fixes have
     * precedence, see {@see FixerPriority}.
     *
     * @param array<class-string, array<string, bool>> $options see {@see Options}
     *
     * @return list<Rule>
     */
    public static function rules(array $options = []): array
    {
        $files = glob(__DIR__.'/Rule/*Rule.php');
        $rules = [];
        foreach (false === $files ? [] : $files as $file) {
            /** @var class-string<Rule> $class */
            $class = __NAMESPACE__.'\\Rule\\'.basename($file, '.php');
            $rules[] = new $class(...$options[$class] ?? []);
        }

        usort($rules, static fn (Rule $a, Rule $b): int => FixerPriority::of($b->getDefinition()->code) <=> FixerPriority::of($a->getDefinition()->code));

        return $rules;
    }
}
