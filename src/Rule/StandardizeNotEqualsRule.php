<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `standardize_not_equals`: `<>` becomes `!=`.
 *
 * Ported from `StandardizeNotEqualsFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class StandardizeNotEqualsRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'standardize_not_equals';
    }

    protected function name(): string
    {
        return 'Standardize not equals';
    }

    protected function message(): string
    {
        return 'Use `!=` instead of `<>`.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach ($tokens->all as $index => $token) {
            if ($token->is(T_IS_NOT_EQUAL) && '<>' === $token->text) {
                $rewrite = new Rewrite($tokens);
                $rewrite->replace($index, '!=');

                yield $index => $rewrite;
            }
        }
    }
}
