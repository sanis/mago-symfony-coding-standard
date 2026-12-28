<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\OptInRuleInterface;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/** Ported from ListSyntaxFixer (MIT, see THIRD_PARTY_NOTICES.md). */
final class ListSyntaxRule extends AbstractTokenRule implements OptInRuleInterface
{
    protected function fixerName(): string
    {
        return 'list_syntax';
    }

    protected function name(): string
    {
        return 'Short list syntax';
    }

    protected function message(): string
    {
        return 'Use brackets for array destructuring.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        if (!$tokens->parses) {
            return;
        }

        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_LIST)) {
                continue;
            }

            $open = $tokens->next($index);
            if (null === $open || !$tokens->is($open, '(') || null === ($close = $tokens->blockEnd($open))) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->delete($index);
            $rewrite->replace($open, '[');
            $rewrite->replace($close, ']');

            yield $index => $rewrite;
        }
    }
}
