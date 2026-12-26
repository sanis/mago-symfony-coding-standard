<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Project;

/** One thing a check reports. A note is advice and does not fail the run. */
final class Finding
{
    private function __construct(
        public readonly string $path,
        public readonly ?int $line,
        public readonly string $message,
        public readonly bool $isNote,
    ) {
    }

    public static function problem(string $path, string $message, ?int $line = null): self
    {
        return new self($path, $line, $message, false);
    }

    public static function note(string $path, string $message, ?int $line = null): self
    {
        return new self($path, $line, $message, true);
    }
}
