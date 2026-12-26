<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/** Runs one extension rule through Mago itself. */
abstract class AbstractRuleTestCase extends TestCase
{
    /** The rule under test, without `symfony/`. */
    abstract protected function rule(): string;

    protected function assertFixes(string $expected, string $input): void
    {
        $mago = new MagoWorkspace();
        $rules = ['symfony/'.$this->rule()];

        self::assertSame($expected, $mago->fix(['Case' => $input], '8.1', $rules, safety: [])['Case']);
        self::assertGreaterThan(0, $mago->report(['Case' => $input], '8.1', $rules)['Case']);
        self::assertSame(0, $mago->report(['Case' => $expected], '8.1', $rules)['Case']);
    }

    protected function assertAccepts(string $code): void
    {
        $mago = new MagoWorkspace();

        self::assertSame(0, $mago->report(['Case' => $code], '8.1', ['symfony/'.$this->rule()])['Case']);
    }
}
