<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/**
 * How far one PHP-CS-Fixer rule is covered, judged by the harness's results
 * rather than by the name of a Mago rule.
 *
 * Only cases where the code has to change count towards `passed` and `total`:
 * leaving right code alone is no achievement. Damage is counted apart, in
 * `damaged`: right code that is changed or reported, and code that parsed and
 * no longer does.
 */
final class Coverage
{
    public const DONE = 'done';
    public const PARTIAL = 'partial';
    public const NEEDS_RULE = 'needs an extension rule';
    public const IMPOSSIBLE = 'not possible';

    public const ALL = [self::DONE, self::PARTIAL, self::NEEDS_RULE, self::IMPOSSIBLE, Status::Omitted->value];

    private function __construct(
        public readonly string $category,
        public readonly Entry $entry,
        public readonly ?int $passed,
        public readonly int $total,
        public readonly int $damaged,
    ) {
    }

    public static function of(string $fixer, Entry $entry, CaseSet $cases, KnownFailures $known): self
    {
        $changing = array_filter($cases->cases($fixer), static fn (HarnessCase $case): bool => $case->changes());
        if (!$entry->status->isDone()) {
            $category = match ($entry->status) {
                Status::Impossible => self::IMPOSSIBLE,
                Status::Omitted => Status::Omitted->value,
                default => self::NEEDS_RULE,
            };

            return new self($category, $entry, null, count($changing), 0);
        }

        $failures = $known->read($fixer);
        $passed = count(array_diff_key($changing, $failures));
        $damaged = count(array_filter($failures, static fn (array $failure): bool => 'missed' !== $failure['kind']));

        $category = match (true) {
            // Reporting a problem is not yet fixing it.
            $entry->needsRule, !$entry->fixes => self::NEEDS_RULE,
            count($changing) === $passed && [] === $failures => self::DONE,
            default => self::PARTIAL,
        };

        return new self($category, $entry, $passed, count($changing), $damaged);
    }
}
