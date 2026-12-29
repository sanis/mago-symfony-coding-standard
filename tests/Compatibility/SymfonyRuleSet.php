<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

use PhpCsFixer\Fixer\ConfigurableFixerInterface;
use PhpCsFixer\Fixer\FixerInterface;
use PhpCsFixer\FixerFactory;
use PhpCsFixer\RuleSet\RuleSet;
use PhpCsFixer\WhitespacesFixerConfig;

/** What the selected sets resolve to in the installed PHP-CS-Fixer. */
final class SymfonyRuleSet
{
    public const HEADER = "This file is part of the package.\n\nSee LICENSE for details.";

    private const SYMFONY = ['@Symfony' => true, '@Symfony:risky' => true];

    /** Options whose list order changes the result. Every other list is a set. */
    private const ORDERED_OPTIONS = ['order', 'imports_order'];

    /** @var array<string, FixerInterface> */
    private array $fixers = [];

    /** @var array<string, array<array-key, mixed>|bool> */
    private readonly array $rules;

    /** @param array<string, bool|array<string, mixed>> $rules */
    public function __construct(array $rules = self::SYMFONY)
    {
        $set = new RuleSet($rules);
        $this->rules = $set->getRules();

        $factory = (new FixerFactory())->registerBuiltInFixers();
        $factory->useRuleSet($set);
        foreach ($factory->getFixers() as $fixer) {
            $this->fixers[$fixer->getName()] = $fixer;
        }

        ksort($this->fixers);
    }

    public static function header(): self
    {
        return new self(['header_comment' => ['header' => self::HEADER], ...self::SYMFONY]);
    }

    public static function phpMigration(): self
    {
        // Symfony comes last so its options win for shared fixers.
        return new self(['@PHP8x5Migration' => true, '@PHP8x5Migration:risky' => true, ...self::SYMFONY]);
    }

    public static function phpUnitMigration(): self
    {
        return new self(['@PHPUnit11x0Migration:risky' => true, 'php_unit_attributes' => true, ...self::SYMFONY]);
    }

    /** @return list<string> */
    public function additions(): array
    {
        return array_values(array_diff($this->names(), (new self())->names()));
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->fixers);
    }

    public function fixer(string $name): FixerInterface
    {
        return $this->fixers[$name];
    }

    /**
     * The options the preset sets explicitly, without the fixer's defaults.
     *
     * @return array<array-key, mixed>
     */
    public function declaredOptions(string $name): array
    {
        $options = $this->rules[$name];

        return is_array($options) ? $options : [];
    }

    /**
     * Whether an upstream test that configured the fixer this way ran it as the preset does.
     *
     * @param array<array-key, mixed>|null $configuration
     * @param array<string, mixed>         $options       options on top of the preset's
     */
    public function isSymfonyConfiguration(string $name, ?array $configuration, array $options = []): bool
    {
        if (!$this->fixers[$name] instanceof ConfigurableFixerInterface) {
            return true;
        }

        return $this->effective($name, $configuration ?? []) === $this->effective($name, $options + $this->declaredOptions($name));
    }

    /** @param array{indent: string, lineEnding: string}|null $whitespaces */
    public function isSymfonyWhitespace(?array $whitespaces): bool
    {
        $default = new WhitespacesFixerConfig();

        return null === $whitespaces || ['indent' => $default->getIndent(), 'lineEnding' => $default->getLineEnding()] === $whitespaces;
    }

    /** @param array<array-key, mixed> $configuration */
    private function effective(string $name, array $configuration): mixed
    {
        $fixer = clone $this->fixers[$name];
        if (!$fixer instanceof ConfigurableFixerInterface) {
            throw new \LogicException(sprintf('%s takes no configuration.', $name));
        }

        $fixer->configure($configuration);

        $property = new \ReflectionProperty($fixer, 'configuration');

        return $this->canonical($property->getValue($fixer), null);
    }

    private function canonical(mixed $value, int|string|null $key): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        $result = [];
        foreach ($value as $childKey => $child) {
            $result[$childKey] = $this->canonical($child, $childKey);
        }

        if (!array_is_list($result)) {
            ksort($result);
        } elseif (!in_array($key, self::ORDERED_OPTIONS, true)) {
            usort($result, static fn (mixed $a, mixed $b): int => serialize($a) <=> serialize($b));
        }

        return $result;
    }
}
