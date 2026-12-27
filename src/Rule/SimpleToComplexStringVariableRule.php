<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `simple_to_complex_string_variable`: `"${name}"` is written
 * `"{$name}"`.
 *
 * Ported from `SimpleToComplexStringVariableFixer` (MIT, see
 * THIRD_PARTY_NOTICES.md).
 */
final class SimpleToComplexStringVariableRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'simple_to_complex_string_variable';
    }

    protected function name(): string
    {
        return 'Simple to complex string variable';
    }

    protected function message(): string
    {
        return 'Write `{$name}` instead of `${name}`.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach ($tokens->all as $index => $token) {
            // Not `${expr}`, which names a variable by an expression.
            if (!$token->is(T_DOLLAR_OPEN_CURLY_BRACES) || !$tokens->is($index + 1, T_STRING_VARNAME)) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $before = $tokens->all[$index - 1]->text;
            // A literal `$` right before would turn `{$` into something else.
            if (1 === preg_match('/(?<!\\\\)(?:\\\\{2})*\$$/D', $before)) {
                $rewrite->replace($index - 1, substr($before, 0, -1).'\\$');
            }

            $rewrite->replace($index, '{');
            $rewrite->replace($index + 1, '$'.$tokens->all[$index + 1]->text);

            yield $index => $rewrite;
        }
    }
}
