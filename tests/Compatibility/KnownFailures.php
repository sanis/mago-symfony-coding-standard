<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/**
 * The cases that do not pass, one file per fixer, grouped by reason:
 * `known-failures/<fixer>.json`.
 */
final class KnownFailures
{
    /** @return array<string, string> reason by case id */
    public function read(string $fixer): array
    {
        $file = $this->path($fixer);
        if (!is_file($file)) {
            return [];
        }

        /** @var array<string, list<string>> $groups */
        $groups = json_decode((string) file_get_contents($file), true, 4, JSON_THROW_ON_ERROR);
        $failures = [];
        foreach ($groups as $reason => $ids) {
            foreach ($ids as $id) {
                $failures[$id] = $reason;
            }
        }

        return $failures;
    }

    /**
     * Writes the current failures. A reason already recorded for a case is kept,
     * so a more precise one can be written by hand.
     *
     * @param array<string, string> $failures
     */
    public function write(string $fixer, array $failures): void
    {
        $known = $this->read($fixer);
        $groups = [];
        foreach ($failures as $id => $reason) {
            $groups[$known[$id] ?? $reason][] = $id;
        }

        ksort($groups);
        foreach ($groups as &$ids) {
            sort($ids);
        }

        unset($ids);

        if ($groups === []) {
            if (is_file($this->path($fixer))) {
                unlink($this->path($fixer));
            }

            return;
        }

        file_put_contents(
            $this->path($fixer),
            json_encode($groups, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n",
        );
    }

    /** @return list<string> the fixers that have a file */
    public function fixers(): array
    {
        return array_map(
            static fn (string $file): string => basename($file, '.json'),
            glob(__DIR__ . '/known-failures/*.json') ?: [],
        );
    }

    private function path(string $fixer): string
    {
        return __DIR__ . '/known-failures/' . $fixer . '.json';
    }
}
