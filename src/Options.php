<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony;

use Sanis\MagoSymfony\Rule\NoSuperfluousPhpdocTagsRule;

/**
 * The options of the rules. Mago passes a rule of an extension only `enabled`,
 * `level` and `exclude`, so they come from the environment of the worker:
 * `[extension-hosts.symfony-coding-standard.environment]` in `mago.toml`, which Mago merges into
 * the preset's host.
 */
final class Options
{
    private const PREFIX = 'SYMFONY_CS_';

    /** By variable, the rule and the parameter of its constructor. Every option is off unless set. */
    private const VARIABLES = [
        'SYMFONY_CS_NO_SUPERFLUOUS_PHPDOC_TAGS_ALLOW_MIXED' => [NoSuperfluousPhpdocTagsRule::class, 'allowMixed'],
    ];

    /**
     * @param array<array-key, string> $environment
     *
     * @return array<class-string, array<string, bool>> the constructor arguments of each rule that has some
     *
     * @throws \InvalidArgumentException for a variable with the prefix that is no option, or a value that is neither `true` nor `false`
     */
    public static function fromEnvironment(array $environment): array
    {
        $options = [];
        foreach ($environment as $variable => $value) {
            if (!str_starts_with((string) $variable, self::PREFIX)) {
                continue;
            }

            if (!isset(self::VARIABLES[$variable])) {
                throw new \InvalidArgumentException(sprintf('Unknown option "%s". The options are: %s.', $variable, implode(', ', array_keys(self::VARIABLES))));
            }

            if ('true' !== $value && 'false' !== $value) {
                throw new \InvalidArgumentException(sprintf('The option "%s" takes "true" or "false", not "%s".', $variable, $value));
            }

            [$rule, $parameter] = self::VARIABLES[$variable];
            $options[$rule][$parameter] = 'true' === $value;
        }

        return $options;
    }
}
