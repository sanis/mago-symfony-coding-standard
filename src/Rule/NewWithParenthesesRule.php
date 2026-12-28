<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;

/** Ported from PHP-CS-Fixer `NewWithParenthesesFixer` (MIT, see THIRD_PARTY_NOTICES.md). */
final class NewWithParenthesesRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'new_with_parentheses';
    }

    protected function name(): string
    {
        return 'Anonymous class parentheses';
    }

    protected function message(): string
    {
        return 'Omit empty parentheses after an anonymous class keyword.';
    }

    protected function apply(Code $code): void
    {
        for ($i = 0; $i < $code->count(); ++$i) {
            if (!$code->is($i, T_CLASS)) {
                continue;
            }

            $open = $code->next($i);
            if (null === $open || !$code->is($open, '(')) {
                continue;
            }

            $close = $open + 1;
            if ($code->is($close, T_WHITESPACE)) {
                ++$close;
            }
            if (!$code->is($close, ')')) {
                continue;
            }

            $code->change($open);
            // Keep the keyword apart from extends or implements.
            $code->set($open, $code->is($close + 1, T_EXTENDS, T_IMPLEMENTS) ? ' ' : '');
            for ($j = $open + 1; $j <= $close; ++$j) {
                $code->clear($j);
            }
        }
    }
}
