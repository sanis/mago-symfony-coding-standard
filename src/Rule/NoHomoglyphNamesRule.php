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
    /** PHP-CS-Fixer splits qualified names into their parts, all of them names. */
    private const NAMES = [T_VARIABLE, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE];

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
        [$read, $taken] = $this->kept($tokens);
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(self::NAMES)) {
                continue;
            }

            $names = array_flip($this->bareNames($token->text));
            if (array_intersect_key($names, $read)) {
                continue;
            }

            $replaced = $this->ascii($token->text);
            if ($replaced === $token->text) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            if (!array_intersect_key($names, $taken)) {
                $rewrite->replace($index, $replaced);
            }

            yield $index => $rewrite;
        }
    }

    /**
     * The lowercased names that stay as they are: those `"${name}"` reads, which
     * is not renamed, and those whose ASCII spelling the file has already, in
     * this or another look-alike form, so that renaming would merge two. The
     * latter are still reported.
     *
     * @return array{array<string, true>, array<string, true>}
     */
    private function kept(Tokens $tokens): array
    {
        $read = [];
        $taken = [];
        $spellings = [];
        foreach ($tokens->all as $token) {
            if ($token->is(T_STRING_VARNAME)) {
                $read[strtolower($token->text)] = true;
            } elseif ($token->is(self::NAMES)) {
                foreach ($this->bareNames($token->text) as $name) {
                    $spellings[strtolower($this->ascii($name))][$name === $this->ascii($name) ? strtolower($name) : $name] = true;
                }
            }
        }

        foreach ($spellings as $forms) {
            if (count($forms) > 1) {
                foreach (array_keys($forms) as $form) {
                    $taken[strtolower((string) $form)] = true;
                }
            }
        }

        return [$read, $taken];
    }

    /** @return list<string> the lowercased names in a variable or a qualified name */
    private function bareNames(string $text): array
    {
        return explode('\\', strtolower(ltrim($text, '$\\')));
    }

    private function ascii(string $text): string
    {
        // Only non-ASCII characters, as the list also names a few ASCII ones.
        return (
            preg_replace_callback(
                '/[^\x00-\x7F]/u',
                static fn (array $match): string => Homoglyphs::REPLACEMENTS[$match[0]] ?? $match[0],
                $text,
            ) ?? $text
        );
    }
}
