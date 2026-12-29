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
    /** @var array<string, RuleMap> */
    private static array $maps = [];

    /** @return iterable<string, array{string}> */
    public static function coveredFixers(): iterable
    {
        foreach (RuleMap::byFixer() as $fixer => $map) {
            $entry = $map->entries[$fixer];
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

    public function testCaseAndRuleVersionRequirementsBothApply(): void
    {
        $case = new HarnessCase('default', '<?php', '<?php', '8.4', false);
        self::assertSame('8.4', $case->phpFor(Entry::formatter()));
        self::assertSame('8.4', $case->phpFor(Entry::formatter(php: '8.2')));
        self::assertSame('8.5', $case->phpFor(Entry::formatter(php: '8.5')));
    }

    public function testHeaderCommentAndTheFormatterSettle(): void
    {
        $this->assertSettles('header_comment', ['symfony/header_comment']);
    }

    public function testTrimArraySpacesAndTheFormatterSettle(): void
    {
        $this->assertSettles('trim_array_spaces', ['symfony/trim_array_spaces']);
    }

    public function testDestructuringAndTheFormatterSettle(): void
    {
        $this->assertSettles('list_syntax', ['symfony/list_syntax', 'symfony/trim_array_spaces']);
    }

    public function testEveryListedCaseStillExists(): void
    {
        $known = new KnownFailures();
        foreach ($known->fixers() as $fixer) {
            $map = self::map($fixer);
            self::assertTrue($map->entries[$fixer]->status->isDone(), sprintf('%s has a list but nothing covers it.', $fixer));
            self::assertSame(
                [],
                array_keys(array_diff_key($known->read($fixer), $map->cases()->cases($fixer))),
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
        $broken = [];
        foreach (RuleMap::byFixer() as $fixer => $map) {
            $entry = $map->entries[$fixer];
            if (Status::Builtin !== $entry->status || $entry->fixes) {
                continue;
            }

            $harness = new Harness($map->cases(), $map, $map->workspace());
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
        $misrecorded = [];
        foreach (RuleMap::byFixer() as $fixer => $map) {
            $entry = $map->entries[$fixer];
            if (Status::Builtin !== $entry->status || !$entry->fixes) {
                continue;
            }

            $mago = $map->workspace();
            $passing = array_filter(
                array_diff_key($map->cases()->cases($fixer), (new KnownFailures())->read($fixer)),
                static fn (HarnessCase $case): bool => $case->changes(),
            );
            $groups = [];
            foreach (array_values($passing) as $i => $case) {
                $groups[$case->phpFor($entry)]["case-$i"] = $case;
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
                    if (!$map->cases()->oracle->acceptsBuiltinFix($fixer, $case, $fixed[$name])) {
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

    /** @param list<string> $rules */
    private function assertSettles(string $fixer, array $rules): void
    {
        $map = self::map($fixer);
        $sources = [];
        foreach ($map->cases()->cases($fixer) as $case) {
            $php = $case->phpFor($map->entries[$fixer]);
            $sources[$php][] = $case->input;
            $sources[$php][] = $case->expected;
        }

        foreach ($sources as $php => $group) {
            [, $fights] = $map->workspace()->fixAndFormat($group, (string) $php, $rules);
            self::assertSame([], $fights);
        }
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
        $map = self::map($fixer);
        $harness = new Harness($map->cases(), $map, $map->workspace());
        foreach ($map->groups as $group => $entries) {
            if (isset($entries[$fixer]) && !isset($tried[$group])) {
                $tried[$group] = true;
                try {
                    $found += $harness->failuresOfEach(array_keys(array_filter($entries, static fn (Entry $entry): bool => $entry->status->isDone())));
                } catch (\RuntimeException) {
                    // Each fixer of the group then runs alone, and fails with its own message.
                }
            }
        }

        return $found[$fixer] ?? $harness->failures($fixer);
    }

    private static function map(string $fixer): RuleMap
    {
        if ([] === self::$maps) {
            self::$maps = RuleMap::byFixer();
        }

        return self::$maps[$fixer];
    }
}
