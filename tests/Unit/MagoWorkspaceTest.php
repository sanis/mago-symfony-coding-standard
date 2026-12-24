<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/** A broken run must not look like a case that fails. */
final class MagoWorkspaceTest extends TestCase
{
    public function testAWorkerThatDoesNotStartFailsTheRun(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('exited with');

        (new MagoWorkspace(__DIR__ . '/no-such-worker.php'))->fix(['Case' => "<?php\n"], '8.1', ['symfony/phpdoc_order']);
    }

    public function testAnUnknownRuleFailsTheRun(): void
    {
        $this->expectException(\RuntimeException::class);

        (new MagoWorkspace())->report(['Case' => "<?php\n"], '8.1', ['symfony/nothing']);
    }
}
