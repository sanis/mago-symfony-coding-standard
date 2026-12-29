<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/** Symfony's groups in map/fixers, or the additions of one preset in map/sets. */
final class RuleMap
{
    /** @var array<string, array<string, Entry>> entries by group, then fixer name */
    public readonly array $groups;

    /** @var array<string, Entry> */
    public readonly array $entries;

    private ?CaseSet $cases = null;

    public function __construct(
        public readonly ?string $preset = null,
    ) {
        $groups = [];
        $entries = [];
        $root = dirname(__DIR__, 2).'/map/';
        $files = null === $preset ? glob($root.'fixers/*.php') : [$root.'sets/'.$preset.'.php'];
        foreach (false === $files ? [] : $files as $file) {
            $group = basename($file, '.php');
            $groups[$group] = require $file;
            foreach ($groups[$group] as $fixer => $entry) {
                if (isset($entries[$fixer])) {
                    throw new \LogicException(sprintf('"%s" is in the rule map twice.', $fixer));
                }

                $entries[$fixer] = $entry;
            }
        }

        ksort($entries);
        $this->groups = $groups;
        $this->entries = $entries;
    }

    /** @return list<self> */
    public static function all(): array
    {
        $maps = [new self()];
        foreach (glob(dirname(__DIR__, 2).'/map/sets/*.php') ?: [] as $file) {
            $maps[] = new self(basename($file, '.php'));
        }

        return $maps;
    }

    /** @return array<string, self> the map responsible for each fixer */
    public static function byFixer(): array
    {
        $maps = [];
        foreach (self::all() as $map) {
            foreach (array_keys($map->entries) as $fixer) {
                if (isset($maps[$fixer])) {
                    throw new \LogicException(sprintf('"%s" belongs to two presets.', $fixer));
                }

                $maps[$fixer] = $map;
            }
        }

        return $maps;
    }

    public function cases(): CaseSet
    {
        return $this->cases ??= new CaseSet(ruleSet: match ($this->preset) {
            null => new SymfonyRuleSet(),
            'header' => SymfonyRuleSet::header(),
            'php-migration' => SymfonyRuleSet::phpMigration(),
            'phpunit-migration' => SymfonyRuleSet::phpUnitMigration(),
            default => throw new \LogicException('Unknown preset '.$this->preset),
        });
    }

    public function workspace(): MagoWorkspace
    {
        if ('header' === $this->preset) {
            return new MagoWorkspace(environment: ['SYMFONY_CS_HEADER_COMMENT_HEADER' => SymfonyRuleSet::HEADER]);
        }

        return new MagoWorkspace(preset: $this->preset);
    }
}
