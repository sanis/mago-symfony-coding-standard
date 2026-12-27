<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `string_line_ending`: the lines of strings and of inline HTML end
 * with a line feed.
 *
 * Ported from `StringLineEndingFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class StringLineEndingRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'string_line_ending';
    }

    protected function name(): string
    {
        return 'String line ending';
    }

    protected function message(): string
    {
        return 'End the lines of the string with a line feed.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach ($tokens->all as $index => $token) {
            if (!$token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_INLINE_HTML]) || !str_contains($token->text, "\r")) {
                continue;
            }

            // Not PHP-CS-Fixer's `\R`, which also takes form feeds and U+2028 for line endings.
            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, str_replace(["\r\n", "\r"], "\n", $token->text));

            yield $index => $rewrite;
        }
    }
}
