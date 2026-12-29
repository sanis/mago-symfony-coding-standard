<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/** One expected/input pair taken from a PHP-CS-Fixer fixer test. */
final class UpstreamCase
{
    /**
     * @param array<array-key, mixed>|null                             $configuration
     * @param array{indent: string, lineEnding: non-empty-string}|null $whitespaces
     */
    public function __construct(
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

    /**
     * The file the upstream test names, relative to the installed package, or
     * only its base name when it names none there. Never absolute, never `..`.
     */
    public function relativeFile(): ?string
    {
        if (null === $this->file) {
            return null;
        }

        $path = realpath($this->file);
        $root = realpath($this->installedIn).\DIRECTORY_SEPARATOR;

        return false !== $path && str_starts_with($path, $root)
            ? str_replace(\DIRECTORY_SEPARATOR, '/', substr($path, strlen($root)))
            : basename($this->file);
    }

    /** Stable across runs, across checkouts and across data provider reordering. */
    public function id(): string
    {
        $content = [$this->input, $this->expected, $this->configuration, $this->whitespaces];
        if (null !== $this->file) {
            $content[] = $this->relativeFile();
        }
        // Some configurations name directories of the installed package.
        array_walk_recursive($content, function (mixed &$value): void {
            if (\is_string($value)) {
                $value = str_replace($this->installedIn, '', $value);
            }
        });

        return $this->method.':'.substr(sha1(serialize($content)), 0, 10);
    }
}
