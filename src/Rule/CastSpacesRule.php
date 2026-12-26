<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `cast_spaces`: `( int )$a` becomes `(int) $a`.
 *
 * Ported from `CastSpacesFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class CastSpacesRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'cast_spaces';
    }

    protected function name(): string
    {
        return 'Cast spaces';
    }

    protected function message(): string
    {
        return 'Write a cast without inner spaces and with one space after it.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $casts = [T_ARRAY_CAST, T_BOOL_CAST, T_DOUBLE_CAST, T_INT_CAST, T_OBJECT_CAST, T_STRING_CAST, T_UNSET_CAST];
        // `(void)` is a token of its own from PHP 8.5.
        if (defined('T_VOID_CAST')) {
            $casts[] = (int) constant('T_VOID_CAST');
        }

        foreach ($tokens->all as $index => $token) {
            if (!$token->is($casts)) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $changed = false;

            $cast = str_replace([' ', "\t"], '', $token->text);
            if ($cast !== $token->text) {
                $rewrite->replace($index, $cast);
                $changed = true;
            }

            $after = $tokens->all[$index + 1] ?? null;
            if (null === $after) {
                continue;
            }

            if (!$after->is(T_WHITESPACE)) {
                $rewrite->append($index, ' ');
                $changed = true;
            } elseif (' ' !== $after->text && '' === trim($after->text, " \t")) {
                $rewrite->replace($index + 1, ' ');
                $changed = true;
            }

            if ($changed) {
                yield $index => $rewrite;
            }
        }
    }
}
