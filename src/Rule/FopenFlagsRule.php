<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Syntax\AbstractFopenFlagRule;

/**
 * PHP-CS-Fixer `fopen_flags` with `b_mode` off, as Symfony sets it: an `fopen()`
 * mode names neither `t` nor `b`.
 *
 * Ported from `FopenFlagsFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class FopenFlagsRule extends AbstractFopenFlagRule
{
    protected function fixerName(): string
    {
        return 'fopen_flags';
    }

    protected function name(): string
    {
        return 'fopen flags';
    }

    protected function message(): string
    {
        return 'Leave `b` and `t` out of the `fopen()` mode.';
    }

    protected function mode(string $mode): ?string
    {
        $mode = str_replace(['b', 't'], '', $mode);

        return '' === $mode ? null : $mode;
    }
}
