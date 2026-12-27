<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rewrite\Token;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;

/**
 * PHP-CS-Fixer `empty_loop_body` with Symfony's `style: braces`.
 *
 * Ported from `EmptyLoopBodyFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class EmptyLoopBodyRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'empty_loop_body';
    }

    protected function name(): string
    {
        return 'Empty loop body';
    }

    protected function message(): string
    {
        return 'Write the body of an empty loop as `{}`.';
    }

    protected function apply(Code $code): void
    {
        for ($index = $code->count() - 1; $index > 0; --$index) {
            if (!$code->is($index, T_FOR, T_FOREACH, T_WHILE)) {
                continue;
            }

            $end = $code->blockEnd((int) $code->nextOf($index, '('));
            $semicolon = $code->next($end);
            if (null === $semicolon || !$code->is($semicolon, ';') || $code->is($index, T_WHILE) && !$this->takesBody($code, $semicolon)) {
                continue;
            }

            $code->change($index);
            $code->set($semicolon, '{');
            $code->insert($semicolon + 1, Token::of('}'));
        }
    }

    /**
     * Whether `{}` may stand for this `;`. The `while` that ends a `do` needs
     * its `;`. PHP-CS-Fixer misses a `do` whose body has no braces.
     */
    private function takesBody(Code $code, int $semicolon): bool
    {
        return Code::parses($code->partialCode(0, $semicolon - 1).'{}'.$code->partialCode($semicolon + 1, $code->count() - 1));
    }
}
