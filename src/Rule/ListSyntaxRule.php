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

        for ($index = 0, $count = count($tokens->all); $index < $count; ++$index) {
            if (!$tokens->is($index, T_LIST)) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $end = $index;
            for ($i = $index; $i <= $end; ++$i) {
                if (!$tokens->is($i, T_LIST)) {
                    continue;
                }

                $open = $tokens->next($i);
                if (null === $open || !$tokens->is($open, '(') || null === ($close = $tokens->blockEnd($open))) {
                    return;
                }

                $end = max($end, $close);
                $rewrite->delete($i);
                $rewrite->replace($open, '[');
                $rewrite->replace($close, ']');
            }

            yield $index => $rewrite;
            $index = $end;
        }
    }
}
