<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Homoglyphs;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_homoglyph_names`: a character that looks like an ASCII one is
 * replaced by it in variables and names.
 *
 * Ported from `NoHomoglyphNamesFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoHomoglyphNamesRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'no_homoglyph_names';
    }

    protected function name(): string
    {
        return 'No homoglyph names';
    }

    protected function message(): string
    {
        return 'The name holds a character that only looks like an ASCII one.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        // `"${name}"` is not renamed, so neither is the variable it reads.
        $interpolated = [];
        foreach ($tokens->all as $token) {
            if ($token->is(T_STRING_VARNAME)) {
                $interpolated['$'.$token->text] = true;
            }
        }

        // Renaming one of two declarations onto the other would declare it twice.
        $declared = [];
        foreach ($tokens->all as $index => $token) {
            if ($token->is([T_FUNCTION, T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM, T_CONST])) {
                $name = $tokens->next($index);
                if (null !== $name && $tokens->is($name, T_STRING)) {
                    $declared[strtolower($tokens->all[$name]->text)] = true;
                }
            }
        }

        foreach ($tokens->all as $index => $token) {
            // PHP-CS-Fixer splits qualified names into their parts, all of them names.
            if (!$token->is([T_VARIABLE, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE]) || isset($interpolated[$token->text])) {
                continue;
            }

            // Only non-ASCII characters, as the list also names a few ASCII ones.
            $replaced = preg_replace_callback(
                '/[^\x00-\x7F]/u',
                static fn (array $match): string => Homoglyphs::REPLACEMENTS[$match[0]] ?? $match[0],
                $token->text,
            );
            if (
                null === $replaced
                || $replaced === $token->text
                || isset($declared[strtolower($token->text)], $declared[strtolower($replaced)])
            ) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, $replaced);

            yield $index => $rewrite;
        }
    }
}
