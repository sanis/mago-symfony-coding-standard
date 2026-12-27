<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Syntax\AbstractFopenFlagRule;

/**
 * PHP-CS-Fixer `fopen_flag_order`: the flags of an `fopen()` mode are sorted,
 * with `t` and `b` last.
 *
 * Ported from `FopenFlagOrderFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class FopenFlagOrderRule extends AbstractFopenFlagRule
{
    protected function fixerName(): string
    {
        return 'fopen_flag_order';
    }

    protected function name(): string
    {
        return 'fopen flag order';
    }

    protected function message(): string
    {
        return 'Order the flags of the `fopen()` mode, with `t` and `b` last.';
    }

    protected function mode(string $mode): ?string
    {
        preg_match_all('/[^+]\+?/', $mode, $matches);
        $flags = $matches[0];
        $rank = static fn (string $flag): int => match ($flag) {
            'b' => 2,
            't' => 1,
            default => 0,
        };
        usort($flags, static fn (string $a, string $b): int => [$rank($a), $a] <=> [$rank($b), $b]);
        $sorted = implode('', $flags);

        // Unlike PHP-CS-Fixer, which would turn `we` into `ew`: PHP reads the mode from the first flag.
        return str_contains('acrwx', $sorted[0]) ? $sorted : null;
    }
}
