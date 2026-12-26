<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_alias_language_construct_call`: `die` becomes `exit`.
 *
 * Ported from `NoAliasLanguageConstructCallFixer` (MIT, see
 * THIRD_PARTY_NOTICES.md).
 */
final class NoAliasLanguageConstructCallRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'no_alias_language_construct_call';
    }

    protected function name(): string
    {
        return 'No alias language construct call';
    }

    protected function message(): string
    {
        return 'Use `exit` instead of `die`.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach ($tokens->all as $index => $token) {
            if ($token->is(T_EXIT) && 'exit' !== strtolower($token->text)) {
                $rewrite = new Rewrite($tokens);
                $rewrite->replace($index, 'exit');

                yield $index => $rewrite;
            }
        }
    }
}
