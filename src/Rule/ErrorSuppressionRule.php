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
 * PHP-CS-Fixer `error_suppression` as Symfony sets it: a deprecation notice is
 * raised with `@trigger_error()`, and no other `@` is touched.
 *
 * Unlike PHP-CS-Fixer, which looks only at the last token of the arguments, the
 * level has to be `E_USER_DEPRECATED` itself, after a message.
 *
 * Ported from `ErrorSuppressionFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class ErrorSuppressionRule extends AbstractFunctionCallRule
{
    protected function fixerName(): string
    {
        return 'error_suppression';
    }

    protected function name(): string
    {
        return 'Error suppression';
    }

    protected function message(): string
    {
        return 'Raise a deprecation notice with `@trigger_error()`.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        foreach ($calls->named('trigger_error') as $call) {
            if (
                !$this->raisesDeprecation($tokens, $call)
                || Arguments::isAssignedByReference($tokens, $call)
                || $tokens->is($tokens->previous($call->name), ord('@'))
            ) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->prepend($call->name, '@');

            yield $call->name => $rewrite;
        }
    }

    private function raisesDeprecation(Tokens $tokens, FunctionCall $call): bool
    {
        $count = count($call->arguments);
        if ($count < 2) {
            return false;
        }

        [$first, $last] = Arguments::bounds($tokens, $call, $count - 1);
        $level =
            $first === $last || 'error_level' === $tokens->all[$first]->text && ':' === $tokens->all[(int) $tokens->next($first)]->text
                ? ltrim($tokens->all[$last]->text, '\\')
                : null;

        return (
            'E_USER_DEPRECATED' === $level
                // `error_level: Foo::E_USER_DEPRECATED` is more than the constant.
                && ($first === $last || $tokens->next((int) $tokens->next($first)) === $last)
        );
    }
}
