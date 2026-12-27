<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/** What the code reads as without some of its comments. */
final class CommentRemoval
{
    /**
     * Every docblock of the file as removed. Several rules remove docblocks in
     * the same pass, so a rule may count only on those it keeps itself: unset
     * them here.
     *
     * @return array<int, string> by the index of the comment
     */
    public static function docBlocks(Tokens $tokens): array
    {
        $docBlocks = [];
        foreach ($tokens->all as $index => $token) {
            if ($token->is(T_DOC_COMMENT)) {
                $docBlocks[$index] = '';
            }
        }

        return $docBlocks;
    }

    /**
     * Whether replacing the comments of `$replacements` makes the rest of the
     * file read as other tokens, with those of `$gone` replaced already.
     *
     * The whole file is read: a part of it may start inside a string.
     *
     * @param array<int, string> $gone         by the index of the comment
     * @param array<int, string> $replacements by the index of the comment
     */
    public static function joinTokens(Tokens $tokens, array $gone, array $replacements): bool
    {
        return self::read($tokens, $gone) !== self::read($tokens, $gone + $replacements);
    }

    /**
     * @param array<int, string> $replacements
     *
     * @return list<array{int, string}> the kind and text of each token that is
     *                                  no whitespace and no comment
     */
    private static function read(Tokens $tokens, array $replacements): array
    {
        $code = '';
        foreach ($tokens->all as $index => $token) {
            $code .= $replacements[$index] ?? $token->text;
        }

        $read = [];
        foreach (\PhpToken::tokenize($code) as $token) {
            if (!$token->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])) {
                $read[] = [$token->id, $token->text];
            }
        }

        return $read;
    }
}
