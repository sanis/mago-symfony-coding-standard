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

use PhpCsFixer\Fixer\FixerInterface;
use PhpCsFixer\Tests\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\Upstream\RecordingFixer;

abstract class AbstractFixerTestCase extends TestCase
{
    /** @var RecordingFixer|null */
    protected $fixer;

    /**
     * @var list<array{
     *     expected: string,
     *     input: string|null,
     *     configuration: array<array-key, mixed>|null,
     *     whitespaces: array{indent: string, lineEnding: non-empty-string}|null,
     *     file: string|null,
     * }>
     */
    public $recorded = [];

    private bool $errorHandlerInstalled = false;

    public function startRecording(): void
    {
        $this->fixer = $this->createFixer();
        $this->recorded = [];
    }

    /** Removes the error handler `expectDeprecation()` installs, as nothing else tears a method down here. */
    public function stopRecording(): void
    {
        if ($this->errorHandlerInstalled) {
            restore_error_handler();
            $this->errorHandlerInstalled = false;
        }
    }

    public function expectDeprecation(): void
    {
        if (!$this->errorHandlerInstalled) {
            set_error_handler(static fn (): bool => true);
            $this->errorHandlerInstalled = true;
        }
    }

    /** @return RecordingFixer */
    protected function createFixer()
    {
        $class = preg_replace('/^(PhpCsFixer)\\\\Tests(\\\\.+)Test$/', '$1$2', static::class);

        $fixer = new $class();
        if (!$fixer instanceof FixerInterface) {
            throw new \LogicException(sprintf('%s is not a fixer.', $class));
        }

        return new RecordingFixer($fixer);
    }

    protected function doTest(string $expected, ?string $input = null, ?\SplFileInfo $fileInfo = null): void
    {
        if (null === $this->fixer) {
            throw new \LogicException('startRecording() was not called.');
        }

        $this->recorded[] = [
            'expected' => $expected,
            'input' => $input,
            'configuration' => $this->fixer->configuration,
            'whitespaces' => $this->fixer->whitespaces,
            'file' => null === $fileInfo ? null : $fileInfo->getPathname(),
        ];
    }
}
