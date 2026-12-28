<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Nodes;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `attribute_block_no_spaces`: `#[ Foo ]` becomes `#[Foo]`.
 *
 * Ported from `AttributeBlockNoSpacesFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class AttributeBlockNoSpacesRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'attribute_block_no_spaces';
    }

    protected function name(): string
    {
        return 'Attribute block no spaces';
    }

    protected function message(): string
    {
        return 'Remove the space just inside `#[` and `]`.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = CurrentFile::nodes($tokens, $file);
        foreach ($nodes->of(NodeKind::AttributeList) as $list) {
            $index = $nodes->first($list);
            $close = $nodes->last($list);
            if (null === $index || null === $close || $this->formatterKeepsBroken($nodes, $tokens, $list, $index, $close)) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $changed = false;
            foreach ([$index + 1, $close - 1] as $space) {
                // Only whitespace alone, not the one before or after a comment.
                if (
                    !$tokens->is($space, T_WHITESPACE)
                    || $tokens->is($space - 1, T_COMMENT, T_DOC_COMMENT)
                    || $tokens->is($space + 1, T_COMMENT, T_DOC_COMMENT)
                ) {
                    continue;
                }

                $rewrite->delete($space);
                $changed = true;
            }

            if ($changed) {
                yield $index => $rewrite;
            }
        }
    }

    /** Whether Mago's formatter holds the list over several lines, whatever stands just inside it. */
    private function formatterKeepsBroken(Nodes $nodes, Tokens $tokens, Node $list, int $open, int $close): bool
    {
        foreach ($nodes->outsideBrackets($open + 1, $close - 1) as $i) {
            if (
                $tokens->is($i, T_COMMENT, T_DOC_COMMENT)
                && (
                    $this->isLineBreak($tokens, $i - 1)
                    || $tokens->previous($i) === $open
                    && $this->isLineBreak($tokens, $i + 1)
                )
            ) {
                return true;
            }
        }

        $attributes = array_filter(
            $nodes->children($list),
            static fn (Node $child): bool => NodeKind::Attribute === $child->kind,
        );
        if (count($attributes) < 2) {
            return false;
        }

        foreach ($attributes as $attribute) {
            for ($i = $nodes->first($attribute) ?? $close; $i < $nodes->last($attribute); ++$i) {
                if (
                    $this->isLineBreak($tokens, $i)
                    && !$tokens->is($i - 1, ord(','))
                    && !$tokens->is($i + 1, ord(')'), ord(']'), ord('}'))
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    private function isLineBreak(Tokens $tokens, int $index): bool
    {
        return $tokens->is($index, T_WHITESPACE) && str_contains($tokens->all[$index]->text, "\n");
    }
}
