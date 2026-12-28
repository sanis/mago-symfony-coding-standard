<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

/**
 * Every rule the map calls covered runs PHP-CS-Fixer's own cases through Mago.
 * The cases that do not pass must be exactly the listed ones, so a case that
 * starts to pass fails the test until it is taken off its list.
 */
#[RequiresPhp('>= 8.5.0')]
final class CompatibilityTest extends TestCase
{
    private static ?CaseSet $cases = null;

    /** @return iterable<string, array{string}> */
    public static function coveredFixers(): iterable
    {
        foreach ((new RuleMap())->entries as $fixer => $entry) {
            if ($entry->status->isDone()) {
                yield $fixer => [$fixer];
            }
        }
    }

    #[DataProvider('coveredFixers')]
    public function testCasesFailExactlyAsListed(string $fixer): void
    {
        $found = array_map(Harness::kind(...), self::failures($fixer));
        $listed = array_map(static fn (array $failure): string => $failure['kind'], (new KnownFailures())->read($fixer));
        ksort($found);
        ksort($listed);

        self::assertSame(
            $listed,
            $found,
            sprintf('Run `composer compat -- %s` to see the difference, with `--update` to rewrite the list.', $fixer),
        );
    }

    /** All its upstream cases, those that set `allow_mixed` among them, with the option on. */
    public function testNoSuperfluousPhpdocTagsWithAllowMixed(): void
    {
        $cases = new CaseSet(['allow_mixed' => true]);
        $mago = new MagoWorkspace(environment: ['SYMFONY_CS_NO_SUPERFLUOUS_PHPDOC_TAGS_ALLOW_MIXED' => 'true']);

        self::assertSame([], (new Harness($cases, new RuleMap(), $mago))->failures('no_superfluous_phpdoc_tags'));
    }

    public function testTrimArraySpacesAndTheFormatterSettle(): void
    {
        $sources = [];
        foreach (self::cases()->cases('trim_array_spaces') as $case) {
            $sources[$case->php][] = $case->input;
            $sources[$case->php][] = $case->expected;
        }

        foreach ($sources as $php => $group) {
            [, $fights] = (new MagoWorkspace())->fixAndFormat($group, (string) $php, ['symfony/trim_array_spaces']);
            self::assertSame([], $fights);
        }
    }

    public function testEveryListedCaseStillExists(): void
    {
        $known = new KnownFailures();
        $map = new RuleMap();
        foreach ($known->fixers() as $fixer) {
            self::assertTrue($map->entries[$fixer]->status->isDone(), sprintf('%s has a list but nothing covers it.', $fixer));
            self::assertSame(
                [],
                array_keys(array_diff_key($known->read($fixer), self::cases()->cases($fixer))),
                sprintf('%s lists cases that are no longer extracted.', $fixer),
            );
        }
    }

    public function testEveryListedCaseHasAWrittenCause(): void
    {
        $known = new KnownFailures();
        foreach ($known->fixers() as $fixer) {
            foreach ($known->read($fixer) as $id => $failure) {
                self::assertNotSame('', trim($failure['reason']), $fixer.':'.$id);
                self::assertStringStartsNotWith(KnownFailures::PLACEHOLDER, $failure['reason'], $fixer.':'.$id);
                self::assertContains($failure['kind'], ['altered', 'broken', 'missed'], $fixer.':'.$id);
            }
        }
    }

    /** Neither the formatter nor a fix may leave code that no longer parses. */
    public function testNoFixBreaksCode(): void
    {
        $known = new KnownFailures();
        $unexpected = [];
        foreach ($known->fixers() as $fixer) {
            foreach ($known->read($fixer) as $id => $failure) {
                if ('broken' === $failure['kind']) {
                    $unexpected[] = $fixer.':'.$id;
                }
            }
        }

        self::assertSame([], $unexpected);
    }

    public function testRulesThatOnlyReportDoNotBreakCodeWhenTheirFixesRun(): void
    {
        $harness = new Harness(self::cases(), new RuleMap());
        $broken = [];
        foreach ((new RuleMap())->entries as $fixer => $entry) {
            if (Status::Builtin !== $entry->status || $entry->fixes) {
                continue;
            }

            $failures = $harness->failuresWith($fixer, Entry::builtin(implode(' ', $entry->rules), '', $entry->php));

            foreach (array_keys($failures, Harness::BROKEN, true) as $id) {
                $broken[] = $fixer.':'.$id;
            }
        }

        self::assertSame([], $broken);
    }

    /** The fixes the map says need `--potentially-unsafe` are the ones that do. */
    public function testFixSafetyIsRecorded(): void
    {
        $mago = new MagoWorkspace();
        $misrecorded = [];
        foreach ((new RuleMap())->entries as $fixer => $entry) {
            if (Status::Builtin !== $entry->status || !$entry->fixes) {
                continue;
            }

            $passing = array_filter(
                array_diff_key(self::cases()->cases($fixer), (new KnownFailures())->read($fixer)),
                static fn (HarnessCase $case): bool => $case->changes(),
            );
            $groups = [];
            foreach (array_values($passing) as $i => $case) {
                $groups[$entry->php ?? $case->php]["case-$i"] = $case;
            }

            $unfixed = 0;
            foreach ($groups as $php => $cases) {
                $fixed = $mago->fix(
                    array_map(static fn (HarnessCase $case): string => $case->input, $cases),
                    (string) $php,
                    $entry->rules,
                    safety: [],
                );
                foreach ($cases as $name => $case) {
                    if ($fixed[$name] !== $case->expected && !$mago->sameLayout($fixed[$name], $case->expected, (string) $php)) {
                        ++$unfixed;
                    }
                }
            }

            if ($unfixed > 0 !== $entry->potentiallyUnsafe) {
                $misrecorded[] = $fixer;
            }
        }

        self::assertSame([], $misrecorded);
    }

    /**
     * The fixers of a group of the map run together, on first use.
     *
     * @return array<string, string>
     */
    private static function failures(string $fixer): array
    {
        static $found = [];
        static $tried = [];
        $map = new RuleMap();
        $harness = new Harness(self::cases(), $map);
        foreach ($map->groups as $group => $entries) {
            if (isset($entries[$fixer]) && !isset($tried[$group])) {
                $tried[$group] = true;
                try {
                    $groupFailures = $harness->failuresOfEach(array_keys(array_filter($entries, static fn (Entry $entry): bool => $entry->status->isDone())));
                    $counts = (new KnownFailures())->differences();
                    foreach (array_keys($groupFailures) as $name) {
                        self::assertSame($counts[$name] ?? 0, $harness->differences($name), $name);
                    }
                    $found += $groupFailures;
                } catch (\RuntimeException) {
                    // Each fixer of the group then runs alone, and fails with its own message.
                }
            }
        }

        return $found[$fixer] ?? $harness->failures($fixer);
    }

    private static function cases(): CaseSet
    {
        return self::$cases ??= new CaseSet();
    }
}
