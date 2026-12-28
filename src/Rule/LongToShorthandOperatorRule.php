<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Sanis\MagoSymfony\Syntax\AbstractShortOperatorRule;

/**
 * PHP-CS-Fixer `long_to_shorthand_operator`: `$a = $a + 1` becomes `$a += 1`.
 *
 * Unlike PHP-CS-Fixer, leaves a target that holds a call, backticks, `++`, `--`
 * or an assignment, which would then run once instead of twice, and `&`, `|` and `^`
 * of an offset with a quoted string.
 *
 * Ported from `LongToShorthandOperatorFixer` and `AbstractShortOperatorFixer`
 * (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class LongToShorthandOperatorRule extends AbstractShortOperatorRule
{
    protected const OPERATORS = ['+', '-', '*', '/', '&', '.', '%', '|', '^'];

    protected const COMMUTATIVE = ['*', '|', '&', '^'];

    protected function fixerName(): string
    {
        return 'long_to_shorthand_operator';
    }

    protected function name(): string
    {
        return 'Long to shorthand operator';
    }

    protected function message(): string
    {
        return 'Use the shorthand assignment operator.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }
}
