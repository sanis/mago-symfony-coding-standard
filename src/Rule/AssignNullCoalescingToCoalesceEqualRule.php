<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\OptInRuleInterface;
use Sanis\MagoSymfony\Syntax\AbstractShortOperatorRule;

/** Ported from AssignNullCoalescingToCoalesceEqualFixer (MIT, see THIRD_PARTY_NOTICES.md). */
final class AssignNullCoalescingToCoalesceEqualRule extends AbstractShortOperatorRule implements OptInRuleInterface
{
    protected const OPERATORS = ['??'];

    protected function fixerName(): string
    {
        return 'assign_null_coalescing_to_coalesce_equal';
    }

    protected function name(): string
    {
        return 'Null coalescing assignment';
    }

    protected function message(): string
    {
        return 'Use the null coalescing assignment operator.';
    }
}
