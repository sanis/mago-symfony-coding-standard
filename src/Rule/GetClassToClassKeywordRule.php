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
 * PHP-CS-Fixer `get_class_to_class_keyword`: `get_class($a)` becomes `$a::class`,
 * which PHP 8.0 brought, the oldest version Mago checks.
 *
 * Ported from `GetClassToClassKeywordFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class GetClassToClassKeywordRule extends AbstractFunctionCallRule
{
    protected function fixerName(): string
    {
        return 'get_class_to_class_keyword';
    }

    protected function name(): string
    {
        return 'get_class to class keyword';
    }

    protected function message(): string
    {
        return 'Use `::class` on the object instead of `get_class()`.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        foreach ($calls->named('get_class') as $call) {
            $variable = $this->variable($tokens, $call);
            if (null === $variable) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            for ($i = $call->open; $i <= $call->close; ++$i) {
                if (!$tokens->all[$i]->isIgnorable()) {
                    $rewrite->delete($i);
                }
            }

            $rewrite->replace($call->name, $tokens->all[$variable]->text.'::class');

            yield $call->name => $rewrite;
        }
    }

    /** The variable the call is given, in parentheses or not, but not `$this`. */
    private function variable(Tokens $tokens, FunctionCall $call): ?int
    {
        if (
            1 !== count($call->arguments)
            || null !== $call->trailingComma
            || !$call->hasOnlyPlainArguments()
            || Arguments::isUsedFurther($tokens, $call)
            || Arguments::isAssignedByReference($tokens, $call)
        ) {
            return null;
        }

        [$first, $last] = Arguments::bounds($tokens, $call, 0);
        while ('(' === $tokens->all[$first]->text && $tokens->blockEnd($first) === $last) {
            $first = (int) $tokens->next($first);
            $last = (int) $tokens->previous($last);
        }

        return $first === $last && $tokens->is($first, T_VARIABLE) && '$this' !== strtolower($tokens->all[$first]->text)
            ? $first
            : null;
    }
}
