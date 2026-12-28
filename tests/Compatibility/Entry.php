<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/** One PHP-CS-Fixer rule in the rule map (`map/`). */
final class Entry
{
    /**
     * @param list<string> $rules             Mago lint codes that do the work
     * @param bool         $fixes             whether those rules fix what they report
     * @param string|null  $php               the lowest project PHP version the rules run on, when above 8.1
     * @param bool         $needsRule         whether an extension rule is still needed, because what
     *                                        Mago does on its own covers too little
     * @param bool         $potentiallyUnsafe whether some of the fixes need `--potentially-unsafe`
     */
    private function __construct(
        public readonly Status $status,
        public readonly array $rules,
        public readonly string $note,
        public readonly bool $fixes = true,
        public readonly ?string $php = null,
        public readonly bool $needsRule = false,
        public readonly bool $potentiallyUnsafe = false,
    ) {
    }

    /** Mago's formatter, with the settings in `config/mago.toml`. */
    public static function formatter(string $note = '', ?string $php = null): self
    {
        return new self(Status::Formatter, [], $note, php: $php);
    }

    /** A safe extension fix followed by the formatter. */
    public static function finishedBy(string $rule, string $note = ''): self
    {
        return new self(Status::Formatter, [$rule], $note);
    }

    /** A lint rule that ships with Mago, and its fix. */
    public static function builtin(string $rules, string $note = '', ?string $php = null): self
    {
        return new self(Status::Builtin, explode(' ', $rules), $note, php: $php);
    }

    /** A lint rule that ships with Mago and reports the problem, but cannot fix it. */
    public static function reports(string $rules, string $note = '', ?string $php = null): self
    {
        return new self(Status::Builtin, explode(' ', $rules), $note, fixes: false, php: $php);
    }

    /** A rule of this extension, named after the PHP-CS-Fixer rule it ports. */
    public static function extension(string $fixer, string $note = '', ?string $php = null): self
    {
        return new self(Status::Extension, ['symfony/'.$fixer], $note, php: $php);
    }

    /**
     * Rules of this extension for a requirement PHP-CS-Fixer has no fixer for.
     * They report and change nothing.
     *
     * @param string $rules the codes without `symfony/`, separated by spaces
     */
    public static function reportedByExtension(string $rules, string $note = ''): self
    {
        $codes = array_map(static fn (string $rule): string => 'symfony/'.$rule, explode(' ', $rules));

        return new self(Status::Extension, $codes, $note, fixes: false);
    }

    /**
     * Marks an entry that Mago only covers in part, and that an extension rule
     * has to finish. It stays in the harness.
     */
    public function needsRule(): self
    {
        return new self(
            $this->status,
            $this->rules,
            $this->note,
            $this->fixes,
            $this->php,
            needsRule: true,
            potentiallyUnsafe: $this->potentiallyUnsafe,
        );
    }

    /** Marks fixes that a plain `mago lint --fix` leaves out. */
    public function potentiallyUnsafe(): self
    {
        return new self(
            $this->status,
            $this->rules,
            $this->note,
            $this->fixes,
            $this->php,
            $this->needsRule,
            potentiallyUnsafe: true,
        );
    }

    /** Needs an extension rule that does not exist yet. */
    public static function planned(string $note = ''): self
    {
        return new self(Status::Planned, [], $note);
    }

    /** Targets an API older than the suites this preset supports. */
    public static function omitted(string $reason): self
    {
        return new self(Status::Omitted, [], $reason);
    }

    public static function impossible(string $reason): self
    {
        return new self(Status::Impossible, [], $reason);
    }
}
