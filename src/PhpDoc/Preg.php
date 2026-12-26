<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

/**
 * Regular expressions run as PHP-CS-Fixer's `Preg` runs them: as UTF-8, and
 * byte by byte when the subject is not valid UTF-8.
 *
 * Patterns are passed without the `u` modifier.
 */
final class Preg
{
    /**
     * @param array<array-key, string>|null $matches
     *
     * @param-out array<array-key, string> $matches
     */
    public static function match(string $pattern, string $subject, ?array &$matches = null, int $offset = 0): bool
    {
        $result = preg_match($pattern.'u', $subject, $matches, 0, $offset);
        if (false === $result) {
            $result = preg_match($pattern, $subject, $matches, 0, $offset);
        }

        return 1 === $result;
    }

    /** @return list<string> what the first group of the pattern matched */
    public static function matchAll(string $pattern, string $subject): array
    {
        if (false === preg_match_all($pattern.'u', $subject, $matches)) {
            preg_match_all($pattern, $subject, $matches);
        }

        return $matches[1] ?? [];
    }

    /** Leaves the subject as it is when the pattern cannot be run. */
    public static function replace(string $pattern, string $replacement, string $subject): string
    {
        return (
            preg_replace($pattern.'u', $replacement, $subject)
                ?? preg_replace($pattern, $replacement, $subject)
                ?? $subject
        );
    }

    /**
     * Leaves the subject as it is when the pattern cannot be run.
     *
     * @param callable(array<array-key, string>): string $callback
     */
    public static function replaceCallback(string $pattern, callable $callback, string $subject, int $limit = -1): string
    {
        return (
            preg_replace_callback($pattern.'u', $callback, $subject, $limit)
                ?? preg_replace_callback($pattern, $callback, $subject, $limit)
                ?? $subject
        );
    }

    /** @return list<string> the parts, with what the first group matched between them */
    public static function split(string $pattern, string $subject): array
    {
        $flags = PREG_SPLIT_NO_EMPTY | PREG_SPLIT_DELIM_CAPTURE;
        $parts = preg_split($pattern.'u', $subject, -1, $flags);
        if (false === $parts) {
            $parts = preg_split($pattern, $subject, -1, $flags);
        }

        return false === $parts ? [$subject] : $parts;
    }
}
