<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit;

use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

final class WorkerTest extends TestCase
{
    /** `max_memory_limit` came with PHP 8.5; a raise above it is not enforced. */
    #[RequiresPhp('>= 8.5.0')]
    public function testALargeFileIsLintedUnderALowMaximumMemoryLimit(): void
    {
        $mago = new MagoWorkspace(phpOptions: ['-d', 'memory_limit=128M', '-d', 'max_memory_limit=512M']);
        // The comparison makes the rule read the whole file.
        $large = "<?php\n\nreturn [\n    'found' => \$value === null,\n";
        $large .= str_repeat("    1, 2, 3, 4, 5, 6, 7, 8, 9, 0,\n", 26_000);

        $sources = ['Large' => $large."];\n", 'Small' => "<?php\n\n\$found = \$value === null;\n"];

        self::assertSame(['Large' => 1, 'Small' => 1], $mago->report($sources, '8.3', ['symfony/yoda_style']));
    }
}
