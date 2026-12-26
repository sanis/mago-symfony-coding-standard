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

            $chunks = $this->chunks($tokens, $class);
            if ([] === $chunks) {
                continue;
            }

            $sortedUpTo = $chunks[array_key_last($chunks)][1];

            $reordered = $chunks;
            usort($reordered, static fn (array $a, array $b): int => $b[2] <=> $a[2]);
            if ($chunks === $reordered || $this->wouldCommentOut($tokens, $reordered, $sortedUpTo + 1)) {
                continue;
            }

            $sorted = '';
            foreach ($reordered as [$first, $last]) {
                $sorted .= $this->text($tokens, $first, $last);
            }

            yield [$class->keyword, [[$class->open + 1, $sortedUpTo, $sorted]]];
        }
    }

    /**
     * Each member with what precedes it and the comments after it on its line.
     *
     * @return list<array{int, int, bool}> first and last token, and whether it imports a trait
     */
    private function chunks(Tokens $tokens, ClassLike $class): array
    {
        $chunks = [];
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

            $chunks[] = [$start, $end, ClassMember::TRAIT_USE === $member->kind];
            $start = $end + 1;
        }

        return $chunks;
    }

    /**
     * Unlike upstream, leaves alone a class where the new order would put code
     * behind a `//` comment.
     *
     * @param list<array{int, int, bool}> $chunks    in their new order
     * @param int                         $following the token after the last of them
     */
    private function wouldCommentOut(Tokens $tokens, array $chunks, int $following): bool
    {
        foreach ($chunks as $position => [, $end]) {
            $last = $tokens->all[$end];
            $next = $chunks[$position + 1][0] ?? $following;
            while (
                $tokens->is($next, T_WHITESPACE)
                && '' === trim($tokens->all[$next]->text, " \t")
                || $tokens->is($next, T_COMMENT, T_DOC_COMMENT)
                && 1 === preg_match('~^/\*[^\r\n]*$~D', $tokens->all[$next]->text)
            ) {
                ++$next;
            }

            if ($last->is(T_COMMENT) && !str_starts_with($last->text, '/*') && 1 !== preg_match('~^(\h*[\r\n]|//|#(?!\[))~', $tokens->all[$next]->text)) {
                return true;
            }
        }

        return false;
    }
}
