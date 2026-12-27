<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\AbstractCodeRule;
use Sanis\MagoSymfony\Rewrite\Code;

/**
 * PHP-CS-Fixer `no_empty_statement`.
 *
 * Ported from `NoEmptyStatementFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoEmptyStatementRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'no_empty_statement';
    }

    protected function name(): string
    {
        return 'No empty statement';
    }

    protected function message(): string
    {
        return 'Remove the statement that does nothing.';
    }

    protected function apply(Code $code): void
    {
        for ($index = 0; $index < $code->count(); ++$index) {
            if ($code->is($index, T_BREAK, T_CONTINUE)) {
                $index = (int) $code->next($index);
                if ($code->is($index, T_LNUMBER) && '1' === $code->token($index)->text) {
                    $code->change($index);
                    $code->clearAndMergeWhitespace($index);
                }

                continue;
            }

            // The `;` of `for (;;)` stay.
            if ($code->is($index, T_FOR)) {
                $index = $code->blockEnd((int) $code->next($index)) + 1;

                continue;
            }

            if ($code->is($index, ';')) {
                $this->fixSemicolon($code, $index);
            }
        }
    }

    private function fixSemicolon(Code $code, int $index): void
    {
        $previous = $code->previous($index);
        if (null === $previous) {
            return;
        }

        if ($code->is($previous, '{', ';', T_OPEN_TAG)) {
            $code->change($index);
            $code->clearAndMergeWhitespace($index);

            return;
        }

        if ($code->is($previous, '}')) {
            if ($this->isRedundantAfterBrace($code, $previous)) {
                $code->change($index);
                $code->clearAndMergeWhitespace($index);
            }

            return;
        }

        // The last hook of a property, such as `set;`.
        $next = $code->next($index);
        if (null !== $next && '}' === $code->token($next)->text && 'hook' === $code->token($next)->role) {
            return;
        }

        // A statement that is one name or literal, such as `1;`.
        $before = $code->previous($previous);
        if (
            $code->is($before, ';', '{', '}', T_OPEN_TAG)
            && $code->is($previous, T_CONSTANT_ENCAPSED_STRING, T_DNUMBER, T_LNUMBER, T_STRING, T_VARIABLE)
        ) {
            $code->change($previous);
            $code->clearAndMergeWhitespace($index);
            $code->clearAndMergeWhitespace($previous);
        }
    }

    private function isRedundantAfterBrace(Code $code, int $close): bool
    {
        $before = $code->previous($code->blockStart($close));
        if (null === $before) {
            return false;
        }

        if ($code->is($before, T_ELSE, T_FINALLY, T_NAMESPACE, T_OPEN_TAG, ';', '{', '}')) {
            return true;
        }

        if ($code->is($before, T_STRING)) {
            $keyword = $code->previous($before);
            while (null !== $keyword && $code->is($keyword, ',', T_STRING, T_NS_SEPARATOR, T_EXTENDS, T_IMPLEMENTS)) {
                $keyword = $code->previous($keyword);
            }

            // A named class, interface, trait or enum; an anonymous class has no name before the braces.
            return (
                $code->is($keyword, T_NAMESPACE, T_INTERFACE, T_TRAIT, T_ENUM)
                    || $code->is($keyword, T_CLASS)
                    && !$code->isClassNameOrAnonymousClass((int) $keyword)
            );
        }

        if (!$code->is($before, ')')) {
            return false;
        }

        $beforeParenthesis = $code->previous($code->blockStart($before));
        if ($code->is($beforeParenthesis, T_IF, T_ELSEIF, T_FOR, T_FOREACH, T_WHILE, T_SWITCH, T_CATCH, T_DECLARE)) {
            return true;
        }

        return $code->is($beforeParenthesis, T_STRING) && $code->is($code->previous((int) $beforeParenthesis), T_FUNCTION);
    }
}
