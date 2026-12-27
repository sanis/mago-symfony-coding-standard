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
        // Both in one run, under the same file name.
        $reports = $mago->report(['Case' => $input, 'expected/Case' => $expected], '8.1', $rules);
        self::assertGreaterThan(0, $reports['Case']);
        self::assertSame(0, $reports['expected/Case']);
    }

    protected function assertAccepts(string $code): void
    {
        $mago = new MagoWorkspace();

        self::assertSame(0, $mago->report(['Case' => $code], '8.1', ['symfony/'.$this->rule()])['Case']);
    }

    protected function assertKeepsBehaviour(string $printed, string $program): void
    {
        $fixed = (new MagoWorkspace())->fix(['Case' => $program], '8.1', ['symfony/'.$this->rule()], safety: [])['Case'];

        self::assertSame($printed, self::execute($program));
        self::assertSame($printed, self::execute($fixed));
    }

    private static function execute(string $code): string
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'mago-symfony-');
        file_put_contents($file, $code);
        $output = (string) shell_exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($file).' 2>&1');
        unlink($file);

        return $output;
    }
}
