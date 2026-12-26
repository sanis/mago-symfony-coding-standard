<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `integer_literal_case`: `0XfF` becomes `0xFF`.
 *
 * Ported from `IntegerLiteralCaseFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class IntegerLiteralCaseRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'integer_literal_case';
    }

    protected function name(): string
    {
        return 'Integer literal case';
    }

    protected function message(): string
    {
        return 'Write the prefix of an integer in lower case and its digits in upper case.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_LNUMBER) || 1 !== preg_match('/^0([boxBOX])([0-9a-fA-F_]+)$/', $token->text, $parts)) {
                continue;
            }

            $literal = '0'.strtolower($parts[1]).strtoupper($parts[2]);
            if ($literal === $token->text) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, $literal);

            yield $index => $rewrite;
        }
    }
}
