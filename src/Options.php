<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony;

use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Rule\HeaderCommentRule;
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

    /** By variable, the rule, its constructor parameter and the accepted values or type. */
    private const VARIABLES = [
        'SYMFONY_CS_NO_SUPERFLUOUS_PHPDOC_TAGS_ALLOW_MIXED' => [NoSuperfluousPhpdocTagsRule::class, 'allowMixed', 'bool'],
        'SYMFONY_CS_HEADER_COMMENT_HEADER' => [HeaderCommentRule::class, 'header', 'text'],
        'SYMFONY_CS_HEADER_COMMENT_VALIDATOR' => [HeaderCommentRule::class, 'validator', 'regex'],
        'SYMFONY_CS_HEADER_COMMENT_COMMENT_TYPE' => [HeaderCommentRule::class, 'commentType', ['comment', 'PHPDoc']],
        'SYMFONY_CS_HEADER_COMMENT_LOCATION' => [HeaderCommentRule::class, 'location', ['after_open', 'after_declare_strict']],
        'SYMFONY_CS_HEADER_COMMENT_SEPARATE' => [HeaderCommentRule::class, 'separate', ['both', 'top', 'bottom', 'none']],
    ];

    /**
     * @param array<array-key, string> $environment
     *
     * @return array<class-string, array<string, bool|string>> the constructor arguments of each rule that has some
     *
     * @throws \InvalidArgumentException for a variable with the prefix that is no option, or an invalid value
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

            [$rule, $parameter, $type] = self::VARIABLES[$variable];
            if ('bool' === $type && 'true' !== $value && 'false' !== $value) {
                throw new \InvalidArgumentException(sprintf('The option "%s" takes "true" or "false", not "%s".', $variable, $value));
            }

            if (is_array($type) && !in_array($value, $type, true)) {
                throw new \InvalidArgumentException(sprintf('The option "%s" takes one of "%s".', $variable, implode('", "', $type)));
            }

            if ('regex' === $type) {
                try {
                    Preg::matchOrFail($value, '');
                } catch (\RuntimeException $error) {
                    throw new \InvalidArgumentException(sprintf('The option "%s" requires a valid regular expression.', $variable), previous: $error);
                }
            }

            if ('text' === $type && str_contains(str_replace("\r", '', $value), '*/')) {
                throw new \InvalidArgumentException(sprintf('The option "%s" cannot contain "*/".', $variable));
            }

            $options[$rule][$parameter] = 'bool' === $type ? 'true' === $value : $value;
        }

        return $options;
    }
}
