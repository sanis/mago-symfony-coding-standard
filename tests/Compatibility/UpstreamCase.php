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
        private readonly string $installedIn,
    ) {
    }

    /** Stable across runs, across checkouts and across data provider reordering. */
    public function id(): string
    {
        $content = [$this->input, $this->expected, $this->configuration, $this->whitespaces];
        // Some configurations name directories of the installed package.
        array_walk_recursive($content, function (mixed &$value): void {
            if (\is_string($value)) {
                $value = str_replace($this->installedIn, '', $value);
            }
        });

        return $this->method.':'.substr(sha1(serialize($content)), 0, 10);
    }
}
