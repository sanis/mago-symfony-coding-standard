<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\Arguments;
use Sanis\MagoSymfony\Syntax\FunctionCall;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `implode_call`: `implode()` gets the separator first, and `''`
 * where it got none. The arguments are swapped only when the second is one
 * string.
 *
 * Ported from `ImplodeCallFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class ImplodeCallRule extends AbstractFunctionCallRule
{
    protected function fixerName(): string
    {
        return 'implode_call';
    }

    protected function name(): string
    {
        return 'implode call';
    }

    protected function message(): string
    {
        return 'Call `implode()` with the separator first and the array second.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        foreach ($calls->named('implode') as $call) {
            if (!$call->hasOnlyPlainArguments()) {
                continue;
            }

            if (1 === count($call->arguments)) {
                $rewrite = new Rewrite($tokens);
                $rewrite->prepend(Arguments::bounds($tokens, $call, 0)[0], "'', ");

                yield $call->name => $rewrite;
            } elseif (2 === count($call->arguments)) {
                $rewrite = $this->swap($tokens, $call);
                if (null !== $rewrite) {
                    yield $call->name => $rewrite;
                }
            }
        }
    }

    private function swap(Tokens $tokens, FunctionCall $call): ?Rewrite
    {
        [$first, $last] = Arguments::bounds($tokens, $call, 0);
        $separator = Arguments::token($tokens, $call, 1);
        if (
            null === $separator
            || !$tokens->is($separator, T_CONSTANT_ENCAPSED_STRING)
            || $tokens->is($first, T_CONSTANT_ENCAPSED_STRING)
        ) {
            return null;
        }

        $rewrite = new Rewrite($tokens);
        $array = '';
        for ($i = $first; $i <= $last; ++$i) {
            $array .= $tokens->all[$i]->text;
            $rewrite->delete($i);
        }

        $rewrite->replace($first, $tokens->all[$separator]->text);
        $rewrite->replace($separator, $array);

        return $rewrite;
    }
}
