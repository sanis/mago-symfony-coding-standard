<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `single_line_comment_spacing`: a comment on one line has a space
 * after its opening, and a `/*` comment one before its end.
 *
 * Ported from `SingleLineCommentSpacingFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class SingleLineCommentSpacingRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'single_line_comment_spacing';
    }

    protected function name(): string
    {
        return 'Single line comment spacing';
    }

    protected function message(): string
    {
        return 'Put a space between the comment and what opens or closes it.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_COMMENT)) {
                continue;
            }

            $spaced = self::spaced($token->text);
            if ($spaced === $token->text) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, $spaced);

            yield $index => $rewrite;
        }
    }

    private static function spaced(string $comment): string
    {
        if (str_starts_with($comment, '/*')) {
            // Not an empty comment, a docblock or a comment over several lines.
            if (strlen($comment) < 5 || '*' === $comment[2] || str_contains($comment, "\n")) {
                return $comment;
            }

            return self::spacedAfter('/*', rtrim(substr($comment, 0, -2)).' '.substr($comment, -2));
        }

        if (str_starts_with($comment, '//')) {
            return strlen($comment) < 3 ? $comment : self::spacedAfter('//', $comment);
        }

        return strlen($comment) < 2 || '[' === $comment[1] ? $comment : self::spacedAfter('#', $comment);
    }

    private static function spacedAfter(string $opening, string $comment): string
    {
        return Preg::match('@^'.preg_quote($opening, '@').'\h+.*$@', $comment)
            ? $comment
            : $opening.' '.substr($comment, strlen($opening));
    }
}
