<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_empty_comment`: removes a `/* *\/` comment without text, and
 * a block of `//` or `#` lines of which none has text.
 *
 * Unlike PHP-CS-Fixer it leaves a comment without whose presence the code on
 * both sides would be read as other tokens, as in `return/**\/1`.
 *
 * Ported from `NoEmptyCommentFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoEmptyCommentRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'no_empty_comment';
    }

    protected function name(): string
    {
        return 'No empty comment';
    }

    protected function message(): string
    {
        return 'Remove the empty comment.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        // The last token that stays for certain: `no_empty_phpdoc` may remove a docblock.
        $kept = 0;
        for ($i = 1, $count = count($tokens->all); $i < $count; ++$i) {
            if (!$tokens->is($i, T_COMMENT)) {
                $kept = $tokens->is($i, T_DOC_COMMENT) ? $kept : $i;

                continue;
            }

            $block = $this->block($tokens, $i);
            $i = $block[array_key_last($block)];
            if (!$this->isEmpty($tokens, $block) || $this->joins($tokens, $kept, $block[0])) {
                $kept = $i;

                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->delete(...$block);
            // Where nothing else keeps them apart, the tokens against the comment are
            // part of the fix, so that no other one changes them in the same pass.
            $beside = [$block[0] - 1, $block[array_key_last($block)] + 1];
            if (!$tokens->is($beside[0], T_WHITESPACE, T_OPEN_TAG) && !$tokens->is($beside[1], T_WHITESPACE)) {
                foreach ($beside as $index) {
                    if (isset($tokens->all[$index]) && !$tokens->is($index, T_COMMENT, T_DOC_COMMENT)) {
                        $rewrite->replace($index, $tokens->all[$index]->text);
                    }
                }
            }

            yield $block[0] => $rewrite;
        }
    }

    /**
     * A `/*` comment alone, or the `//` or `#` comments from `$first` on that no
     * blank line separates.
     *
     * @return non-empty-list<int>
     */
    private function block(Tokens $tokens, int $first): array
    {
        $block = [$first];
        $type = $this->type($tokens->all[$first]->text);
        if ('/*' === $type) {
            return $block;
        }

        for ($i = $first + 1; isset($tokens->all[$i]); ++$i) {
            if ($tokens->is($i, T_COMMENT, T_DOC_COMMENT)) {
                if ($this->type($tokens->all[$i]->text) !== $type) {
                    break;
                }

                $block[] = $i;
            } elseif (!$tokens->is($i, T_WHITESPACE) || preg_match_all('/\R/', $tokens->all[$i]->text) > 1) {
                break;
            }
        }

        return $block;
    }

    private function type(string $comment): string
    {
        return str_starts_with($comment, '#') ? '#' : substr($comment, 0, 2);
    }

    /** @param non-empty-list<int> $block */
    private function isEmpty(Tokens $tokens, array $block): bool
    {
        foreach ($block as $i) {
            if (1 !== preg_match('~^(?:(?://|#)\s*|/\*[\s*]*\*+/)$~', $tokens->all[$i]->text)) {
                return false;
            }
        }

        return true;
    }

    /** Whether the tokens around a comment would be read as other tokens without it. */
    private function joins(Tokens $tokens, int $before, int $comment): bool
    {
        $after = $comment + 1;
        while ($tokens->is($after, T_DOC_COMMENT)) {
            ++$after;
        }

        if (!isset($tokens->all[$after]) || $tokens->is($before, T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO, T_WHITESPACE) || $tokens->is($after, T_WHITESPACE)) {
            return false;
        }

        $left = $tokens->all[$before]->text;
        $right = $tokens->all[$after]->text;
        $texts = array_column(\PhpToken::tokenize('<?php '.$left.$right), 'text');

        return array_slice($texts, 1) !== [$left, $right];
    }
}
