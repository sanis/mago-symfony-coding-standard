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
    ) {
    }

    public function changes(): bool
    {
        return $this->input !== $this->expected;
    }
}
