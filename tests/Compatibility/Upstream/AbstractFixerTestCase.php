<?php

/*
 * Stand-in for PHP-CS-Fixer's own `AbstractFixerTestCase`.
 *
 * It is loaded before the real class can be autoloaded, so the upstream fixer
 * tests extend this one instead. Running a test method then records what it
 * configures and which code it expects, without running PHP-CS-Fixer at all.
 * The upstream test classes are `final`, which rules out subclassing them.
 */

declare(strict_types=1);

namespace PhpCsFixer\Tests\Test;

use PhpCsFixer\Tests\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\Upstream\RecordingFixer;

abstract class AbstractFixerTestCase extends TestCase
{
    /** @var RecordingFixer|null */
    protected $fixer;

    /** @var list<array<string, mixed>> */
    public $recorded = [];

    /** @var mixed */
    protected $linter;

    public function startRecording(): void
    {
        $this->fixer = $this->createFixer();
        $this->recorded = [];
    }

    protected function createFixer()
    {
        $class = preg_replace('/^(PhpCsFixer)\\\\Tests(\\\\.+)Test$/', '$1$2', static::class);

        return new RecordingFixer(new $class());
    }

    protected function doTest(string $expected, ?string $input = null, ?\SplFileInfo $fileInfo = null): void
    {
        $this->recorded[] = [
            'expected' => $expected,
            'input' => $input,
            'configuration' => $this->fixer->configuration,
            'whitespaces' => $this->fixer->whitespaces,
            'file' => null === $fileInfo ? null : $fileInfo->getPathname(),
        ];
    }
}
