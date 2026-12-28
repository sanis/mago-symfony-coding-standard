<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/**
 * Runs a fixer's cases through whatever the rule map says does its work.
 *
 * A lint fix passes a case when the fixed input is byte for byte the expected
 * code and the expected code is left alone. Built-in fixes may differ in layout.
 *
 * The formatter lays out the whole file, so a snippet that is not already laid
 * out its way can never match byte for byte. A formatter case passes when input
 * and expected code both format to code PHP-CS-Fixer's rule leaves alone.
 */
final class Harness
{
    /* The reasons that mean code which was already right gets touched. */
    public const ALTERED_BY_FORMATTER = 'Mago formats the expected code into something PHP-CS-Fixer would change.';
    public const ALTERED_BY_FIX = 'The fix changes code that PHP-CS-Fixer leaves alone.';
    public const ALTERED_BY_REPORT = 'Mago reports code that PHP-CS-Fixer leaves alone.';

    /* Worse than any mismatch, so no case may be listed with it. */
    public const BROKEN = 'Mago turns code that parses into code that does not.';

    /** Fixers whose rule reads the path of a file, so their cases run alone, under their own names. */
    private const PATH_DEPENDENT = ['psr_autoloading'];

    /** @var array<string, int> passing cases with different formatted results */
    private array $differences = [];

    public function __construct(
        private readonly CaseSet $cases,
        private readonly RuleMap $map,
        private readonly MagoWorkspace $mago = new MagoWorkspace(),
    ) {
    }

    public function differences(string $fixer): int
    {
        return $this->differences[$fixer] ?? 0;
    }

    /** Which of the three ways a case can fail a reason describes. */
    public static function kind(string $reason): string
    {
        return match ($reason) {
            self::ALTERED_BY_FORMATTER, self::ALTERED_BY_FIX, self::ALTERED_BY_REPORT => 'altered',
            self::BROKEN => 'broken',
            default => 'missed',
        };
    }

    /** @return array<string, string> the reason each failing case fails, by case id */
    public function failures(string $fixer): array
    {
        return $this->failuresWith($fixer, $this->map->entries[$fixer]);
    }

    /**
     * The same for any way of doing the fixer's work, such as one not yet in the map.
     *
     * @return array<string, string>
     */
    public function failuresWith(string $fixer, Entry $entry): array
    {
        return match ($entry->status) {
            Status::Formatter => $this->formatterFailures([$fixer => $entry])[$fixer],
            Status::Builtin, Status::Extension => $entry->fixes
                ? $this->fixFailures([$fixer => $entry])[$fixer]
                : $this->reportFailures([$fixer => $entry])[$fixer],
            Status::Planned, Status::Impossible => [],
        };
    }

    /**
     * {@see failures()} of many fixers in far fewer `mago` runs: those of the
     * formatter share one per PHP version, and so do those of the extension,
     * each in a directory only its own rules see.
     *
     * @param list<string> $fixers
     *
     * @return array<string, array<string, string>> by fixer, for those that can share a run
     */
    public function failuresOfEach(array $fixers): array
    {
        $formatter = [];
        $fixing = [];
        $reporting = [];
        foreach ($fixers as $fixer) {
            $entry = $this->map->entries[$fixer];
            if (Status::Formatter === $entry->status) {
                $formatter[$fixer] = $entry;
            } elseif (Status::Extension === $entry->status && !in_array($fixer, self::PATH_DEPENDENT, true)) {
                if ($entry->fixes) {
                    $fixing[$fixer] = $entry;
                } else {
                    $reporting[$fixer] = $entry;
                }
            }
        }

        return $this->formatterFailures($formatter) + $this->fixFailures($fixing) + $this->reportFailures($reporting);
    }

    /**
     * @param array<string, Entry> $entries
     *
     * @return array<string, array<string, string>>
     */
    private function formatterFailures(array $entries): array
    {
        $failures = array_fill_keys(array_keys($entries), []);
        $plain = $combined = [];
        foreach ($entries as $fixer => $entry) {
            $this->differences[$fixer] = 0;
            if ([] === $entry->rules) {
                $plain[$fixer] = $entry;
            } else {
                $combined[$fixer] = $entry;
            }
        }

        foreach ([...$this->runs($plain), ...$this->runs($combined)] as [$php, $sources, $rules, $settings, $cases]) {
            $fights = [];
            if ([] === $rules) {
                $formatted = $this->mago->format($sources, $php);
            } else {
                [$formatted, $fights] = $this->mago->fixAndFormat($sources, $php, $rules, $settings);
            }

            foreach ($cases as [$fixer, $case, $in, $ex]) {
                $reason = match (true) {
                    $this->breaks($case->input, $formatted[$in]), $this->breaks($case->expected, $formatted[$ex]) => self::BROKEN,
                    isset($fights[$in]), isset($fights[$ex]) => 'The rule and the formatter do not settle.',
                    default => $this->formatterReason($fixer, $formatted[$in], $formatted[$ex]),
                };
                if (null !== $reason) {
                    $failures[$fixer][$case->id] = $reason;
                }
            }
        }

        return $failures;
    }

    private function formatterReason(string $fixer, string $input, string $expected): ?string
    {
        // Damage to code that was already right comes first: it is the worse failure.
        try {
            if ($this->cases->oracle->fix($fixer, $expected) !== $expected) {
                return self::ALTERED_BY_FORMATTER;
            }

            if ($this->cases->oracle->fix($fixer, $input) !== $input) {
                return 'PHP-CS-Fixer would still change the input after Mago has formatted it.';
            }
        } catch (\Throwable) {
            return 'The formatted code cannot be parsed back.';
        }

        if ($input !== $expected) {
            ++$this->differences[$fixer];
        }

        return null;
    }

    /**
     * @param array<string, Entry> $entries by fixer
     *
     * @return array<string, array<string, string>>
     */
    private function fixFailures(array $entries): array
    {
        $failures = array_fill_keys(array_keys($entries), []);
        foreach ($this->runs($entries) as [$php, $sources, $rules, $settings, $cases]) {
            $fixed = $this->mago->fix($sources, $php, $rules, settings: $settings);
            foreach ($cases as [$fixer, $case, $in, $ex]) {
                $input = $fixed[$in];
                $output = $fixed[$ex];
                if ($this->breaks($case->input, $input) || $this->breaks($case->expected, $output)) {
                    $failures[$fixer][$case->id] = self::BROKEN;
                } elseif ($output !== $case->expected) {
                    $failures[$fixer][$case->id] = self::ALTERED_BY_FIX;
                } elseif (
                    Status::Builtin === $entries[$fixer]->status
                        ? !$this->cases->oracle->acceptsBuiltinFix($fixer, $case, $input)
                        : $input !== $case->expected
                ) {
                    $failures[$fixer][$case->id] = $input === $case->input
                        ? 'Mago does not change the input: the rule does not report it, or has no fix.'
                        : 'The fixed input differs from the expected code.';
                }
            }
        }

        return $failures;
    }

    /**
     * A rule that only reports passes a case when it flags code that needs
     * changing and stays silent on code that does not.
     *
     * @param array<string, Entry> $entries by fixer
     *
     * @return array<string, array<string, string>>
     */
    private function reportFailures(array $entries): array
    {
        $failures = array_fill_keys(array_keys($entries), []);
        foreach ($this->runs($entries) as [$php, $sources, $rules, $settings, $cases]) {
            $reports = $this->mago->report($sources, $php, $rules, $settings);
            foreach ($cases as [$fixer, $case, $in, $ex]) {
                if ($reports[$ex] > 0) {
                    $failures[$fixer][$case->id] = self::ALTERED_BY_REPORT;
                } elseif ($case->changes() && 0 === $reports[$in]) {
                    $failures[$fixer][$case->id] = 'Mago does not report the input.';
                }
            }
        }

        return $failures;
    }

    /**
     * The `lint` runs that do the cases of some fixers, one per PHP version.
     *
     * @param array<string, Entry> $entries by fixer
     *
     * @return list<array{string, array<string, string>, list<string>, string, list<array{string, HarnessCase, string, string}>}>
     *                                                                                                                            the PHP version, the sources, the rules, the settings and, for each case, its fixer and the names of its two sources
     */
    private function runs(array $entries): array
    {
        $byPhp = [];
        foreach ($entries as $fixer => $entry) {
            foreach ($this->byPhp($this->cases->cases($fixer), $entry->php) as $php => $cases) {
                $byPhp[$php][$fixer] = array_values($cases);
            }
        }

        $runs = [];
        foreach ($byPhp as $php => $ofFixers) {
            $sources = [];
            $rules = [];
            $listed = [];
            foreach ($ofFixers as $fixer => $cases) {
                // A directory of its own only where fixers share the run.
                $directory = 1 === count($entries) ? '' : $fixer.'/';
                $rules[$fixer] = $entries[$fixer]->rules;
                foreach ($cases as $i => $case) {
                    $in = $case->sourceName($directory."in-$i");
                    $ex = $case->sourceName($directory."ex-$i");
                    $sources[$in] = $case->input;
                    $sources[$ex] = $case->expected;
                    $listed[] = [$fixer, $case, $in, $ex];
                }
            }

            $runs[] = [
                (string) $php,
                $sources,
                array_values(array_unique(array_merge(...array_values($rules)))),
                1 === count($entries) ? '' : MagoWorkspace::keptApart($rules),
                $listed,
            ];
        }

        return $runs;
    }

    private function breaks(string $before, string $after): bool
    {
        return $before !== $after && $this->parses($before) && !$this->parses($after);
    }

    private function parses(string $code): bool
    {
        try {
            \PhpToken::tokenize($code, \TOKEN_PARSE);

            return true;
        } catch (\ParseError) {
            return false;
        }
    }

    /**
     * @param array<string, HarnessCase> $cases
     * @param string|null                $minimum the lowest PHP version the rules run on
     *
     * @return array<string, array<string, HarnessCase>>
     */
    private function byPhp(array $cases, ?string $minimum = null): array
    {
        $groups = [];
        foreach ($cases as $id => $case) {
            $php = null !== $minimum && version_compare($minimum, $case->php, '>') ? $minimum : $case->php;
            $groups[$php][$id] = $case;
        }

        return $groups;
    }
}
