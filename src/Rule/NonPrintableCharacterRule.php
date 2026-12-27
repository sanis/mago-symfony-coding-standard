<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `non_printable_character`: invisible characters are written as
 * escape sequences in strings, and replaced elsewhere.
 *
 * Ported from `NonPrintableCharacterFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 * Unlike it, a string keeps its value, also where its quotes have to change or a
 * backslash stands before the character, and heredoc or nowdoc text that an
 * escape sequence would end early is left alone.
 */
final class NonPrintableCharacterRule extends AbstractTokenRule
{
    /** What replaces each character outside strings, and its escape sequence in them. */
    private const CHARACTERS = [
        "\u{200b}" => ['', '\u{200b}'],
        "\u{2007}" => [' ', '\u{2007}'],
        "\u{202f}" => [' ', '\u{202f}'],
        "\u{2060}" => ['', '\u{2060}'],
        "\u{a0}" => [' ', '\u{a0}'],
    ];

    protected function fixerName(): string
    {
        return 'non_printable_character';
    }

    protected function name(): string
    {
        return 'Non printable character';
    }

    protected function message(): string
    {
        return 'Do not write invisible characters.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $pattern = '/'.implode('|', array_keys(self::CHARACTERS)).'/';
        // The `<<<` of the heredocs and nowdocs the token is in, the innermost last.
        $heredocs = [];
        foreach ($tokens->all as $index => $token) {
            if ($token->is(T_START_HEREDOC)) {
                $heredocs[] = $index;
            } elseif ($token->is(T_END_HEREDOC)) {
                array_pop($heredocs);
            }

            if (1 !== preg_match($pattern, $token->text)) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            if ($token->is(T_CONSTANT_ENCAPSED_STRING)) {
                $rewrite->replace($index, $this->escapeString($token->text));
            } elseif ($token->is(T_ENCAPSED_AND_WHITESPACE)) {
                $heredoc = $heredocs[count($heredocs) - 1] ?? null;
                $before = $tokens->all[$index - 1]->text;
                if (null !== $heredoc && $this->wouldEnd($tokens->all[$heredoc]->text, $before, $token->text)) {
                    continue;
                }

                if (null !== $heredoc && str_contains($tokens->all[$heredoc]->text, "'")) {
                    // Only a heredoc knows escape sequences.
                    $rewrite->replace($heredoc, str_replace("'", '', $tokens->all[$heredoc]->text));
                    $rewrite->replace($index, $this->escape(strtr($token->text, ['\\' => '\\\\', '$' => '\\$'])));
                } else {
                    $rewrite->replace($index, $this->escape($token->text));
                }
            } else {
                $replaced = $this->replace($token);
                if (null === $replaced) {
                    continue;
                }

                $rewrite->replace($index, $replaced);
            }

            yield $index => $rewrite;
        }
    }

    /** Whether a line of the text would end its heredoc with the character escaped. */
    private function wouldEnd(string $start, string $before, string $text): bool
    {
        $label = trim((string) strstr($start, '<'), "<\"' \t\r\n");
        $characters = implode('|', array_keys(self::CHARACTERS));

        // Only what follows a line break starts a line, not what follows an interpolation.
        return 1 === preg_match('/[\r\n][ \t]*'.$label.'(?:'.$characters.')/', substr($before, -1).$text);
    }

    private function escapeString(string $string): string
    {
        $prefix = 'b' === strtolower($string[0]) ? $string[0] : '';
        $string = substr($string, strlen($prefix));
        if ("'" === $string[0]) {
            $value = (string) preg_replace('/\\\\([\\\\\'])/', '$1', substr($string, 1, -1));
            $string = '"'.strtr($value, ['\\' => '\\\\', '$' => '\\$', '"' => '\\"']).'"';
        }

        return $prefix.$this->escape($string);
    }

    /** The source of a double quoted string or a heredoc, with escape sequences for the characters. */
    private function escape(string $source): string
    {
        return (string) preg_replace_callback(
            '/(\\\\*)('.implode('|', array_keys(self::CHARACTERS)).')/',
            // A lone backslash before the character stands for itself and would take the one of the escape.
            static fn (array $match): string => $match[1].(1 === (strlen($match[1]) % 2) ? '\\' : '').self::CHARACTERS[$match[2]][1],
            $source,
        );
    }

    /** The token without the characters; null where it is left as it is. */
    private function replace(\PhpToken $token): ?string
    {
        if (!$token->is([T_STRING_VARNAME, T_INLINE_HTML, T_VARIABLE, T_COMMENT, T_DOC_COMMENT])) {
            return null;
        }

        $text = strtr($token->text, array_map(static fn (array $character): string => $character[0], self::CHARACTERS));
        if ($token->is([T_STRING_VARNAME, T_VARIABLE])) {
            $name = '/^\$?[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*$/';

            return 1 === preg_match($name, $text) ? $text : null;
        }

        if ($token->is(T_INLINE_HTML)) {
            // Must not make an open tag.
            $opens =
                substr_count($text, '<?') > substr_count($token->text, '<?')
                || self::openTags($text) > self::openTags($token->text);

            return $opens ? null : $text;
        }

        if (str_starts_with($text, '/*')) {
            return strpos($text, '*/') === (strlen($text) - 2) ? $text : null;
        }

        // Must not end the line comment early or make an attribute.
        $breaks =
            str_contains($text, '?>') && !str_contains($token->text, '?>')
            || str_starts_with($text, '#[') && !str_starts_with($token->text, '#[');

        return $breaks ? null : $text;
    }

    private static function openTags(string $html): int
    {
        return (int) preg_match_all('/<\?(?:=|php(?:\s|\z)|\s|\z)/i', $html);
    }
}
