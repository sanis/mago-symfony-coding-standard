<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony;

use Mago\Sdk\Extension;
use Mago\Sdk\Linter\Rule;
use Sanis\MagoSymfony\Analysis\CoveredCatch;
use Sanis\MagoSymfony\Analysis\InvalidArgument;
use Sanis\MagoSymfony\Analysis\InvalidDate;
use Sanis\MagoSymfony\Analysis\InvalidRegex;
use Sanis\MagoSymfony\Analysis\MissingGenerics;
use Sanis\MagoSymfony\Analysis\UnusedResult;
use Sanis\MagoSymfony\Rule\HeaderCommentRule;

/**
 * The Symfony coding standard rules and optional analyzer plugins.
 */
final class SymfonyExtension
{
    public const VERSION = '0.1.0';

    private function __construct()
    {
    }

    /** @param array<class-string, array<string, bool|string>> $options see {@see Options} */
    public static function create(array $options = []): Extension
    {
        return new Extension(
            identifier: 'symfony/coding-standard',
            name: 'Symfony coding standard',
            version: self::VERSION,
            linterRules: self::rules($options),
            analyzerPlugins: [new InvalidRegex(), new UnusedResult(), new MissingGenerics(), new CoveredCatch(), new InvalidDate(), new InvalidArgument()],
        );
    }

    /**
     * Rules discovered in `Rule/`, in {@see FixerPriority} order.
     * {@see HeaderCommentRule} requires nonblank header text to register.
     *
     * @param array<class-string, array<string, bool|string>> $options see {@see Options}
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
            $arguments = $options[$class] ?? [];
            if (HeaderCommentRule::class === $class && '' === trim((string) ($arguments['header'] ?? ''))) {
                continue;
            }

            $rule = new $class(...$arguments);
            if ($rule instanceof HeaderCommentRule) {
                $header = $rule;
            }

            $rules[] = $rule;
        }

        $priority = isset($header) ? FixerPriority::withHeader(...) : FixerPriority::of(...);
        usort($rules, static fn (Rule $a, Rule $b): int => $priority($b->getDefinition()->code) <=> $priority($a->getDefinition()->code));

        if (isset($header)) {
            foreach ($rules as $index => $rule) {
                if ($rule !== $header) {
                    $rules[$index] = new PreserveHeader($rule, $header);
                }
            }
        }

        return $rules;
    }
}
