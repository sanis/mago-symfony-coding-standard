<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\ClassElements;
use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `ordered_class_elements` with Symfony's order, `use_trait`:
 * trait imports come before every other member.
 *
 * Ported from `OrderedClassElementsFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class OrderedClassElementsRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'ordered_class_elements';
    }

    protected function name(): string
    {
        return 'Ordered class elements';
    }

    protected function message(): string
    {
        return 'Import traits before declaring anything else.';
    }


    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        $sortedUpTo = -1;
        foreach ((new ClassElements($tokens))->all as $class) {
            // Upstream does not look for classes inside the members it has sorted.
            if ($class->keyword <= $sortedUpTo) {
                continue;
            }

            [$chunks, $isTrait] = $this->chunks($tokens, $class);
            if ([] === $chunks) {
                continue;
            }

            $sortedUpTo = $chunks[array_key_last($chunks)][1];

            $order = [...array_keys($isTrait, true, true), ...array_keys($isTrait, false, true)];
            if (array_keys($chunks) === $order || $this->wouldCommentOut($tokens, $chunks, $order)) {
                continue;
            }

            $sorted = '';
            foreach ($order as $i) {
                $sorted .= $this->text($tokens, ...$chunks[$i]);
            }

            yield [$class->keyword, [[$class->open + 1, $sortedUpTo, $sorted]]];
        }
    }

    /**
     * Each member with what precedes it and the comments after it on its line.
     *
     * @return array{list<array{int, int}>, list<bool>} first and last token, and whether it imports a trait
     */
    private function chunks(Tokens $tokens, ClassLike $class): array
    {
        $chunks = [];
        $isTrait = [];
        $start = $class->open + 1;
        foreach ($class->members as $member) {
            if (ClassMember::PROMOTED_PROPERTY === $member->kind) {
                continue;
            }

            $end = $member->end + 1;
            while ($tokens->is($end, T_COMMENT, T_DOC_COMMENT) || $tokens->is($end, T_WHITESPACE) && '' === trim($tokens->all[$end]->text, " \t")) {
                ++$end;
            }

            --$end;
            if ($tokens->is($end, T_WHITESPACE)) {
                --$end;
            }

            $chunks[] = [$start, $end];
            $isTrait[] = ClassMember::TRAIT_USE === $member->kind;
            $start = $end + 1;
        }

        return [$chunks, $isTrait];
    }

    /**
     * Unlike upstream, leaves alone a class where the new order would put code
     * behind a `//` comment.
     *
     * @param list<array{int, int}> $chunks
     * @param list<int>             $order
     */
    private function wouldCommentOut(Tokens $tokens, array $chunks, array $order): bool
    {
        $following = $chunks[array_key_last($chunks)][1] + 1;
        foreach ($order as $position => $i) {
            $last = $tokens->all[$chunks[$i][1]];
            $next = isset($order[$position + 1]) ? $chunks[$order[$position + 1]][0] : $following;
            if ($last->is(T_COMMENT) && !str_starts_with($last->text, '/*') && 1 !== preg_match('/^\h*[\r\n]/', $tokens->all[$next]->text)) {
                return true;
            }
        }

        return false;
    }
}
