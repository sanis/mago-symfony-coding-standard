<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `single_quote`: a double quoted string that needs no double
 * quotes is single quoted.
 *
 * Ported from `SingleQuoteFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class SingleQuoteRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'single_quote';
    }

    protected function name(): string
    {
        return 'Single quote';
    }

    protected function message(): string
    {
        return 'Use single quotes for the string.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_CONSTANT_ENCAPSED_STRING)) {
                continue;
            }

            $prefix = 'b' === strtolower($token->text[0]) ? $token->text[0] : '';
            $string = substr($token->text, strlen($prefix));
            // A backslash before anything but `"`, `$` or `\` means something else in single quotes.
            if ('"' !== $string[0] || str_contains($string, "'") || 1 === preg_match('/(?<!\\\\)(?:\\\\{2})*\\\\(?!["$\\\\])/', $string)) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, $prefix."'".str_replace(['\\"', '\\$'], ['"', '$'], substr($string, 1, -1))."'");

            yield $index => $rewrite;
        }
    }
}
