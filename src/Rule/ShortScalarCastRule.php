<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `short_scalar_cast`: `(integer) $a` becomes `(int) $a`.
 *
 * Ported from `ShortScalarCastFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class ShortScalarCastRule extends AbstractTokenRule
{
    private const SHORT = ['boolean' => 'bool', 'integer' => 'int', 'double' => 'float', 'real' => 'float', 'binary' => 'string'];

    protected function fixerName(): string
    {
        return 'short_scalar_cast';
    }

    protected function name(): string
    {
        return 'Short scalar cast';
    }

    protected function message(): string
    {
        return 'Use the short name of the cast.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach ($tokens->all as $index => $token) {
            if (!$token->is([T_BOOL_CAST, T_DOUBLE_CAST, T_INT_CAST, T_STRING_CAST])) {
                continue;
            }

            $type = trim(substr($token->text, 1, -1));
            $short = self::SHORT[strtolower($type)] ?? null;
            if (null === $short) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, str_replace($type, $short, $token->text));

            yield $index => $rewrite;
        }
    }
}
