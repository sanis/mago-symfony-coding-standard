<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/** One input and the code Symfony's PHP-CS-Fixer setup turns it into. */
final class HarnessCase
{
    public function __construct(
        public readonly string $id,
        public readonly string $input,
        public readonly string $expected,
        public readonly string $php,
        public readonly bool $computed,
        public readonly ?string $file = null,
    ) {
    }

    /**
     * The name to give this case's code in a Mago workspace: `$id` itself, or,
     * when the upstream test names a file, that file below a directory `$id`.
     */
    public function sourceName(string $id): string
    {
        return null === $this->file ? $id : $id.'/'.substr($this->file, 0, -strlen('.php'));
    }

    public function phpFor(Entry $entry): string
    {
        return null !== $entry->php && version_compare($entry->php, $this->php, '>') ? $entry->php : $this->php;
    }

    public function changes(): bool
    {
        return $this->input !== $this->expected;
    }
}
