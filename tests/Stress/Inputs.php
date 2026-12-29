<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Stress;

use Sanis\MagoSymfony\Tests\Compatibility\HarnessCase;
use Sanis\MagoSymfony\Tests\Compatibility\RuleMap;
use Sanis\MagoSymfony\Tests\Integration\RealCodeTest;

/**
 * What goes through both extensions: each rule's PHP-CS-Fixer cases and
 * rewrites of some of them, and, for all rules together, every fixer's cases
 * and Symfony's components as well.
 *
 * A source is named `<directory>/<number>`, or `<directory>/<number>/<file>`
 * where the upstream case names a file.
 */
final class Inputs
{
    /** How many cases of each rule are rewritten. */
    private const SEEDS = 10;

    /** @var array<string, array<string, string>> by rule, its own sources by name */
    public array $ofRule = [];

    /** @var array<string, string> the sources that only all rules together get, by name */
    public array $common = [];

    /** @var array<string, string> what each source is, by name */
    public array $families = [];

    /** @var list<string> */
    public readonly array $presets;

    private int $number = 0;

    /** @param list<string> $fixers the rules, without `symfony/` */
    public function __construct(array $fixers)
    {
        $maps = RuleMap::byFixer();
        $presets = [];
        $variants = new Variants();
        foreach (array_intersect($fixers, array_keys($maps)) as $fixer) {
            $preset = $maps[$fixer]->preset;
            if (null !== $preset) {
                $presets[$preset] = true;
            }

            $of = $maps[$fixer]->cases()->cases($fixer);
            $sources = [];
            foreach ($of as $case) {
                foreach ([$case->input, $case->expected] as $code) {
                    $sources[$code] ??= [$case, 'an upstream case'];
                }
            }

            foreach ($this->seeds($of) as $case) {
                foreach ($variants->of($case->input, $case->expected) as $key => $code) {
                    $sources[$code] ??= [$case, (string) strstr($key, '#', true)];
                }
            }

            foreach ($sources as $code => [$case, $family]) {
                $name = $case->sourceName($fixer.'/'.++$this->number);
                $this->ofRule[$fixer][$name] = (string) $code;
                $this->families[$name] = $family;
            }
        }

        $this->presets = array_keys($presets);
        $all = [];
        foreach ($maps as $fixer => $map) {
            if (null !== $map->preset && !isset($presets[$map->preset])) {
                continue;
            }

            foreach ($map->cases()->cases($fixer) as $case) {
                $all[$case->input] = $all[$case->expected] = 'a case of some fixer';
            }
        }

        foreach (RealCodeTest::sources() as $code) {
            $all[$code] = 'real code';
            foreach ($variants->ofFile($code) as $family => $variant) {
                $all[$variant] = 'real code, '.$family;
            }
        }

        foreach ($all as $code => $family) {
            $name = 'all/'.++$this->number;
            $this->common[$name] = (string) $code;
            $this->families[$name] = $family;
        }
    }

    /**
     * The cases that change something: the shortest, and others spread over the rest.
     *
     * @param array<string, HarnessCase> $cases
     *
     * @return list<HarnessCase>
     */
    private function seeds(array $cases): array
    {
        $changing = [];
        foreach ($cases as $case) {
            if ($case->changes()) {
                $changing[$case->input] = $case;
            }
        }

        usort($changing, static fn (HarnessCase $a, HarnessCase $b): int => [strlen($a->input), $a->id] <=> [strlen($b->input), $b->id]);
        if (count($changing) <= self::SEEDS) {
            return $changing;
        }

        $seeds = array_slice($changing, 0, intdiv(self::SEEDS, 2));
        $rest = array_slice($changing, count($seeds));
        for ($i = 0, $wanted = self::SEEDS - count($seeds); $i < $wanted; ++$i) {
            $seeds[] = $rest[intdiv($i * count($rest), $wanted)];
        }

        return $seeds;
    }
}
