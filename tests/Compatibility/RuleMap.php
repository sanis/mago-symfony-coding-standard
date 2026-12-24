<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/**
 * The PHP-CS-Fixer part of the rule map: `map/fixers/<group>.php`, one file per
 * group so that rules of different groups can be ported side by side.
 */
final class RuleMap
{
    /** @var array<string, array<string, Entry>> entries by group, then fixer name */
    public readonly array $groups;

    /** @var array<string, Entry> */
    public readonly array $entries;

    public function __construct()
    {
        $groups = [];
        $entries = [];
        $files = glob(dirname(__DIR__, 2) . '/map/fixers/*.php');
        foreach ($files === false ? [] : $files as $file) {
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
}
