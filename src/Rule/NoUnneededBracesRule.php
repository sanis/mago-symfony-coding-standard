<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\AbstractCodeRule;
use Sanis\MagoSymfony\Rewrite\Code;

/**
 * PHP-CS-Fixer `no_unneeded_braces` with Symfony's `namespaces: true`.
 *
 * Ported from `NoUnneededBracesFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoUnneededBracesRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'no_unneeded_braces';
    }

    protected function name(): string
    {
        return 'No unneeded braces';
    }

    protected function message(): string
    {
        return 'Remove braces that belong to no statement.';
    }

    protected function apply(Code $code): void
    {
        for ($index = $code->count() - 1; $index > 0; --$index) {
            if ($code->is($index, '{')) {
                if ($code->is($code->previous($index), '{', '}', T_OPEN_TAG, ':', ';')) {
                    $this->removeBraces($code, $index);
                }
            } elseif ('group' === $code->token($index)->role && '{' === $code->token($index)->text) {
                if ($this->importsOneName($code, $index)) {
                    $this->removeBraces($code, $index);
                }
            }
        }

        $this->unwrapNamespace($code);
    }

    private function removeBraces(Code $code, int $open): void
    {
        $code->change($open);
        $code->clearAndMergeWhitespace($code->blockEnd($open));
        $code->clearAndMergeWhitespace($open);
    }

    private function importsOneName(Code $code, int $open): bool
    {
        $end = $code->blockEnd($open);
        for ($i = $open + 1; $i < $end; ++$i) {
            // `use A\{function b}` has no form without braces.
            if ($code->is($i, ',', T_FUNCTION, T_CONST) || str_contains($code->token($i)->text, "\n")) {
                return false;
            }
        }

        return true;
    }

    /** `namespace A { ... }` around a whole file becomes `namespace A;`. */
    private function unwrapNamespace(Code $code): void
    {
        $namespaces = [];
        for ($i = 0; $i < $code->count(); ++$i) {
            if ($code->is($i, T_NAMESPACE)) {
                $namespaces[] = $i;
            }
        }

        if (1 !== count($namespaces)) {
            return;
        }

        $open = $code->next($namespaces[0]);
        $named = false;
        while (null !== $open && $code->is($open, T_STRING, T_NS_SEPARATOR)) {
            $open = $code->next($open);
            $named = true;
        }

        if (!$named || null === $open || !$code->is($open, '{')) {
            return;
        }

        $close = $code->blockEnd($open);
        $after = $code->next($close);
        if (null !== $after && (!$code->is($after, T_CLOSE_TAG) || null !== $code->next($after))) {
            return;
        }

        $code->change($namespaces[0]);
        $code->clearAndMergeWhitespace($close);
        $code->set($open, ';');

        if (
            $code->is($open - 1, T_WHITESPACE)
            && '' === trim($code->token($open - 1)->text, " \t")
            && !$code->isComment($open - 2)
        ) {
            $code->clearAndMergeWhitespace($open - 1);
        }
    }
}
