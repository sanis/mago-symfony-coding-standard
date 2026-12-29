<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/** How one rule of the standard is, or is not, done. */
enum Status: string
{
    case Formatter = 'formatter';
    case Builtin = 'builtin';
    case Extension = 'extension';
    case Planned = 'planned';
    case Omitted = 'omitted';
    case Impossible = 'impossible';

    /** Whether the harness runs the rule's cases. */
    public function isDone(): bool
    {
        return match ($this) {
            self::Formatter, self::Builtin, self::Extension => true,
            self::Planned, self::Omitted, self::Impossible => false,
        };
    }
}
