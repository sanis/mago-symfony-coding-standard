<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/**
 * The cases that do not pass, one file per fixer: `known-failures/<fixer>.json`.
 *
 * Each file lists case ids by kind of failure, then by the cause:
 *
 * - `missed`: the input does not end up as the expected code;
 * - `altered`: code that was already right is changed or reported;
 * - `broken`: code that parsed no longer does.
 */
final class KnownFailures
{
    private const DIFFERENCES = __DIR__.'/formatter-differences.json';

    /** @return array<string, int> passing cases with different layouts, by fixer */
    public function differences(): array
    {
        return json_decode((string) file_get_contents(self::DIFFERENCES), true, 2, JSON_THROW_ON_ERROR);
    }

    public function recordDifferences(string $fixer, int $count): void
    {
        $counts = $this->differences();
        if (0 === $count) {
            unset($counts[$fixer]);
        } else {
            $counts[$fixer] = $count;
        }
        ksort($counts);
        file_put_contents(self::DIFFERENCES, json_encode($counts, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");
    }

    /** Stands in front of a cause nobody has written yet. */
    public const PLACEHOLDER = 'TODO: ';

    /** @return array<string, array{kind: string, reason: string}> by case id */
    public function read(string $fixer): array
    {
        $file = $this->path($fixer);
        if (!is_file($file)) {
            return [];
        }

        /** @var array<string, array<string, list<string>>> $kinds */
        $kinds = json_decode((string) file_get_contents($file), true, 5, JSON_THROW_ON_ERROR);
        $failures = [];
        foreach ($kinds as $kind => $reasons) {
            foreach ($reasons as $reason => $ids) {
                foreach ($ids as $id) {
                    $failures[$id] = ['kind' => $kind, 'reason' => $reason];
                }
            }
        }

        return $failures;
    }

    /**
     * Writes the current failures. The cause recorded for a case is kept while
     * the case keeps failing the same way; a new one gets a placeholder, to be
     * replaced by hand.
     *
     * @param array<string, string> $failures what the harness found, by case id
     */
    public function write(string $fixer, array $failures): void
    {
        $known = $this->read($fixer);
        $kinds = [];
        foreach ($failures as $id => $found) {
            $kind = Harness::kind($found);
            $reason = ($known[$id]['kind'] ?? null) === $kind ? $known[$id]['reason'] : self::PLACEHOLDER.$found;
            $kinds[$kind][$reason][] = $id;
        }

        if ([] === $kinds) {
            if (is_file($this->path($fixer))) {
                unlink($this->path($fixer));
            }

            return;
        }

        ksort($kinds);
        foreach ($kinds as &$reasons) {
            ksort($reasons);
            foreach ($reasons as &$ids) {
                sort($ids);
            }

            unset($ids);
        }

        unset($reasons);

        file_put_contents(
            $this->path($fixer),
            json_encode($kinds, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n",
        );
    }

    /** @return list<string> the fixers that have a file */
    public function fixers(): array
    {
        return array_map(
            static fn (string $file): string => basename($file, '.json'),
            glob(__DIR__.'/known-failures/*.json') ?: [],
        );
    }

    private function path(string $fixer): string
    {
        return __DIR__.'/known-failures/'.$fixer.'.json';
    }
}
