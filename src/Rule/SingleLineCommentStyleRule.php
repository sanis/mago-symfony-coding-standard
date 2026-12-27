<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `single_line_comment_style` with `comment_types: [hash]`: a `#`
 * comment is written with `//`.
 *
 * Ported from `SingleLineCommentStyleFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class SingleLineCommentStyleRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'single_line_comment_style';
    }

    protected function name(): string
    {
        return 'Single line comment style';
    }

    protected function message(): string
    {
        return 'Write the comment with `//`, not `#`.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach ($tokens->all as $index => $token) {
            // `#[` may be an attribute to a newer PHP.
            if (!$token->is(T_COMMENT) || !str_starts_with($token->text, '#') || str_starts_with($token->text, '#[')) {
                continue;
            }

            // `/#` would become `///`, a comment that takes the division sign with it.
            if ('/' === $tokens->all[$index - 1]->text) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, '//'.substr($token->text, 1));

            yield $index => $rewrite;
        }
    }
}
