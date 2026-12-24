<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/** One PHP-CS-Fixer rule in the rule map (`map/`). */
final class Entry
{
    /**
     * @param list<string> $rules Mago lint codes that do the work
     * @param bool         $fixes whether those rules fix what they report
     * @param string|null  $php   the lowest project PHP version the rules run on, when above 8.1
     */
    private function __construct(
        public readonly Status $status,
        public readonly array $rules,
        public readonly string $note,
        public readonly bool $fixes = true,
        public readonly ?string $php = null,
    ) {}

    /** Mago's formatter, with the settings in `config/mago.toml`. */
    public static function formatter(string $note = ''): self
    {
        return new self(Status::Formatter, [], $note);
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
    public static function extension(string $fixer, string $note = ''): self
    {
        return new self(Status::Extension, ['symfony/' . $fixer], $note);
    }

    /** Needs an extension rule that does not exist yet. */
    public static function planned(string $note = ''): self
    {
        return new self(Status::Planned, [], $note);
    }

    public static function impossible(string $reason): self
    {
        return new self(Status::Impossible, [], $reason);
    }
}
