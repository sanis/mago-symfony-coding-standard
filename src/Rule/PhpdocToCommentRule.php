<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractEditRule;
use Sanis\MagoSymfony\Syntax\Comments;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_to_comment` with Symfony's options: a docblock that
 * documents nothing becomes a plain comment.
 *
 * Ported from `PhpdocToCommentFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocToCommentRule extends AbstractEditRule
{
    protected function fixerName(): string
    {
        return 'phpdoc_to_comment';
    }

    protected function name(): string
    {
        return 'PHPDoc to comment';
    }

    protected function message(): string
    {
        return 'Write a plain comment where there is nothing to document.';
    }

    protected function edits(Tokens $tokens): iterable
    {
        $comments = null;
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_DOC_COMMENT)) {
                continue;
            }

            $comments ??= new Comments($tokens);
            $text = ltrim($token->text, '/*');
            // Nothing is left of `/***/` to close the comment with.
            if ('' === $text || $comments->isHeader($index) || $comments->isBeforeStructuralElement($index)) {
                continue;
            }

            // The whitespace after it is part of the edit, so that no rule
            // about docblocks changes it in the same pass.
            $after = $tokens->is($index + 1, T_WHITESPACE) ? $tokens->all[$index + 1]->text : '';

            yield $index => [$token->pos, $token->pos + strlen($token->text) + strlen($after), '/*'.$text.$after];
        }
    }
}
