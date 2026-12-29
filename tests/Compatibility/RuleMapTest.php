<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

/** The map cannot fall behind PHP-CS-Fixer, the extension or the harness results. */
#[RequiresPhp('>= 8.5.0')]
final class RuleMapTest extends TestCase
{
    /**
     * Upstream test methods that check a fixer's inner workings and no code, so
     * the harness has nothing to take from them.
     */
    private const METHODS_WITHOUT_CODE = 8;

    /** Data sets for PHP versions below the lowest one the Mago SDK supports. */
    private const CASES_FOR_OLDER_PHP = 122;

    /** Cases whose code PHP 8.5 cannot parse, so there is no expected result. */
    private const UNPARSABLE_CASES = 1;

    public function testTheMapHoldsEveryRuleOfTheSymfonySetsAndNoOther(): void
    {
        self::assertSame((new SymfonyRuleSet())->names(), array_keys((new RuleMap())->entries));
    }

    public function testEachPresetMapsExactlyWhatItAdds(): void
    {
        $symfony = new SymfonyRuleSet();
        foreach (RuleMap::all() as $map) {
            if (null === $map->preset) {
                continue;
            }

            $set = $map->cases()->ruleSet;
            self::assertSame($set->additions(), array_keys($map->entries));
            foreach ($symfony->names() as $name) {
                self::assertSame($symfony->declaredOptions($name), $set->declaredOptions($name), $name);
            }
        }
    }

    public function testTheUpstreamTestsWereInstalled(): void
    {
        self::assertDirectoryExists(
            dirname(__DIR__, 2).'/vendor/friendsofphp/php-cs-fixer/tests/Fixer',
            'PHP-CS-Fixer has to be installed from source: run `composer reinstall friendsofphp/php-cs-fixer --prefer-source`.',
        );

        $cases = new CaseSet();
        $total = 0;
        $problems = 0;
        $tooOld = 0;
        $unparsable = 0;
        foreach (array_keys((new RuleMap())->entries) as $fixer) {
            $total += count($cases->cases($fixer));
            $problems += count($cases->problems($fixer));
            $tooOld += $cases->tooOld($fixer);
            $unparsable += $cases->unparsable($fixer);
        }

        self::assertGreaterThan(9_000, $total);
        self::assertSame(self::METHODS_WITHOUT_CODE, $problems);
        self::assertSame(self::CASES_FOR_OLDER_PHP, $tooOld);
        self::assertSame(self::UNPARSABLE_CASES, $unparsable);
    }

    public function testEveryExtensionRuleIsInTheMap(): void
    {
        $entries = array_column((new PageMap())->items(), 'own');
        foreach (RuleMap::all() as $map) {
            $entries = [...$entries, ...array_values($map->entries)];
        }

        $mapped = [];
        foreach ($entries as $entry) {
            if (null !== $entry && in_array($entry->status, [Status::Extension, Status::Formatter], true)) {
                $mapped = [...$mapped, ...$entry->rules];
            }
        }

        $mapped = array_values(array_unique($mapped));

        $registered = array_map(
            static fn (object $rule): string => $rule->getDefinition()->code,
            \Sanis\MagoSymfony\SymfonyExtension::rules([\Sanis\MagoSymfony\Rule\HeaderCommentRule::class => ['header' => SymfonyRuleSet::HEADER]]),
        );
        sort($mapped);
        sort($registered);

        self::assertSame($registered, $mapped);
    }

    /** Less than four in five changing cases is not coverage: an extension rule has to finish it. */
    public function testWeakCoverageIsNotCalledPartial(): void
    {
        foreach ((new Documentation())->coverage() as $fixer => $coverage) {
            if (Coverage::PARTIAL !== $coverage->category) {
                continue;
            }

            self::assertGreaterThanOrEqual(0.8, $coverage->passed / max(1, $coverage->total), $fixer);
        }
    }

    public function testEveryRuleThatCannotBeDoneSaysWhy(): void
    {
        foreach (RuleMap::byFixer() as $fixer => $map) {
            $entry = $map->entries[$fixer];
            if (Status::Impossible === $entry->status) {
                self::assertNotSame('', $entry->note, $fixer);
            }
        }
    }
}
