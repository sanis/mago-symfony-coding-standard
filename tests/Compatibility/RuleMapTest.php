<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

/** The map cannot fall behind PHP-CS-Fixer, the extension or the harness results. */
#[RequiresPhp('>= 8.5')]
final class RuleMapTest extends TestCase
{
    /**
     * Upstream test methods that check a fixer's inner workings and no code, so
     * the harness has nothing to take from them.
     */
    private const METHODS_WITHOUT_CODE = 8;

    public function testTheMapHoldsEveryRuleOfTheSymfonySetsAndNoOther(): void
    {
        self::assertSame((new SymfonyRuleSet())->names(), array_keys((new RuleMap())->entries));
    }

    public function testTheUpstreamTestsWereInstalled(): void
    {
        self::assertDirectoryExists(
            dirname(__DIR__, 2) . '/vendor/friendsofphp/php-cs-fixer/tests/Fixer',
            'PHP-CS-Fixer has to be installed from source: run `composer reinstall friendsofphp/php-cs-fixer --prefer-source`.',
        );

        $cases = new CaseSet();
        $total = 0;
        $problems = 0;
        foreach (array_keys((new RuleMap())->entries) as $fixer) {
            $total += count($cases->cases($fixer));
            $problems += count($cases->problems($fixer));
        }

        self::assertGreaterThan(9_000, $total);
        self::assertSame(self::METHODS_WITHOUT_CODE, $problems);
    }

    public function testEveryExtensionRuleIsInTheMap(): void
    {
        $mapped = [];
        foreach ((new RuleMap())->entries as $entry) {
            if ($entry->status === Status::Extension) {
                $mapped = [...$mapped, ...$entry->rules];
            }
        }

        $registered = array_map(
            static fn (object $rule): string => $rule->getDefinition()->code,
            \Sanis\MagoSymfony\SymfonyExtension::rules(),
        );
        sort($mapped);
        sort($registered);

        self::assertSame($registered, $mapped);
    }

    /** Less than four in five changing cases is not coverage: an extension rule has to finish it. */
    public function testWeakCoverageIsNotCalledPartial(): void
    {
        foreach ((new Documentation())->coverage() as $fixer => $coverage) {
            if ($coverage->category !== Coverage::PARTIAL) {
                continue;
            }

            self::assertGreaterThanOrEqual(0.8, $coverage->passed / max(1, $coverage->total), $fixer);
        }
    }

    public function testEveryRuleThatCannotBeDoneSaysWhy(): void
    {
        foreach ((new RuleMap())->entries as $fixer => $entry) {
            if ($entry->status === Status::Impossible) {
                self::assertNotSame('', $entry->note, $fixer);
            }
        }
    }
}
