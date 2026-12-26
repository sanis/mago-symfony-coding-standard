<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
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
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_ATTRIBUTE)) {
                continue;
            }

            $close = $tokens->blockEnd($index);
            if (null === $close) {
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
}
