<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/**
 * Runs a fixer's cases through whatever the rule map says does its work.
 *
 * A lint fix passes a case when the fixed input is byte for byte the expected
 * code and the expected code is left alone.
 *
 * The formatter lays out the whole file, so a snippet that is not already laid
 * out its way can never match byte for byte. A formatter case passes when input
 * and expected code are formatted to the same result, and PHP-CS-Fixer's own
 * rule has nothing left to change in it.
 */
final class Harness
{
    /* The reasons that mean code which was already right gets touched. */
    public const ALTERED_BY_FORMATTER = 'Mago formats the expected code into something PHP-CS-Fixer would change.';
    public const ALTERED_BY_FIX = 'The fix changes code that PHP-CS-Fixer leaves alone.';
    public const ALTERED_BY_REPORT = 'Mago reports code that PHP-CS-Fixer leaves alone.';

    /* Worse than any mismatch. Only the formatter has such cases, never a fix. */
    public const BROKEN = 'Mago turns code that parses into code that does not.';

    public function __construct(
        private readonly CaseSet $cases,
        private readonly RuleMap $map,
        private readonly MagoWorkspace $mago = new MagoWorkspace(),
    ) {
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
            Status::Formatter => $this->formatterFailures($fixer),
            Status::Builtin, Status::Extension => $entry->fixes
                ? $this->fixFailures($fixer, $entry)
                : $this->reportFailures($fixer, $entry),
            Status::Planned, Status::Impossible => [],
        };
    }

    /** @return array<string, string> */
    private function formatterFailures(string $fixer): array
    {
        $failures = [];
        foreach ($this->byPhp($this->cases->cases($fixer)) as $php => $cases) {
            $inputs = [];
            $expected = [];
            foreach (array_values($cases) as $i => $case) {
                $inputs["in-$i"] = $case->input;
                $expected["ex-$i"] = $case->expected;
            }

            $formatted = $this->mago->format($inputs + $expected, (string) $php);
            foreach (array_values($cases) as $i => $case) {
                $reason = $this->breaks($case->input, $formatted["in-$i"]) || $this->breaks($case->expected, $formatted["ex-$i"])
                    ? self::BROKEN
                    : $this->formatterReason($fixer, $formatted["in-$i"], $formatted["ex-$i"]);
                if (null !== $reason) {
                    $failures[$case->id] = $reason;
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

        return $input === $expected ? null : 'Mago formats the input and the expected code differently.';
    }

    /** @return array<string, string> */
    private function fixFailures(string $fixer, Entry $entry): array
    {
        $failures = [];
        foreach ($this->byPhp($this->cases->cases($fixer), $entry->php) as $php => $cases) {
            $inputs = [];
            $expected = [];
            foreach (array_values($cases) as $i => $case) {
                $inputs[$case->sourceName("in-$i")] = $case->input;
                $expected[$case->sourceName("ex-$i")] = $case->expected;
            }

            $fixed = $this->mago->fix($inputs + $expected, (string) $php, $entry->rules);
            foreach (array_values($cases) as $i => $case) {
                $input = $fixed[$case->sourceName("in-$i")];
                $output = $fixed[$case->sourceName("ex-$i")];
                if ($this->breaks($case->input, $input) || $this->breaks($case->expected, $output)) {
                    $failures[$case->id] = self::BROKEN;
                } elseif ($output !== $case->expected) {
                    $failures[$case->id] = self::ALTERED_BY_FIX;
                } elseif ($input !== $case->expected) {
                    $failures[$case->id] = $input === $case->input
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
     * @return array<string, string>
     */
    private function reportFailures(string $fixer, Entry $entry): array
    {
        $failures = [];
        foreach ($this->byPhp($this->cases->cases($fixer), $entry->php) as $php => $cases) {
            $sources = [];
            foreach (array_values($cases) as $i => $case) {
                $sources[$case->sourceName("in-$i")] = $case->input;
                $sources[$case->sourceName("ex-$i")] = $case->expected;
            }

            $reports = $this->mago->report($sources, (string) $php, $entry->rules);
            foreach (array_values($cases) as $i => $case) {
                if ($reports[$case->sourceName("ex-$i")] > 0) {
                    $failures[$case->id] = self::ALTERED_BY_REPORT;
                } elseif ($case->changes() && 0 === $reports[$case->sourceName("in-$i")]) {
                    $failures[$case->id] = 'Mago does not report the input.';
                }
            }
        }

        return $failures;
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
