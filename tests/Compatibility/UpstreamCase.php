<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/** One expected/input pair taken from a PHP-CS-Fixer fixer test. */
final class UpstreamCase
{
    /**
     * @param array<array-key, mixed>|null                  $configuration
     * @param array{indent: string, lineEnding: string}|null $whitespaces
     */
    public function __construct(
        public readonly string $fixer,
        public readonly string $method,
        public readonly string $expected,
        public readonly ?string $input,
        public readonly ?array $configuration,
        public readonly ?array $whitespaces,
        public readonly ?string $file,
        public readonly string $minimumPhp,
    ) {
    }

    /** Stable across runs and across data provider reordering. */
    public function id(): string
    {
        $content = serialize([$this->input, $this->expected, $this->configuration, $this->whitespaces]);

        return $this->method.':'.substr(sha1($content), 0, 10);
    }
}
