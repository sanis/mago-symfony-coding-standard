<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Rewrite;

/**
 * PHP-CS-Fixer `native_function_casing`: `STRLEN($a)` becomes `strlen($a)`.
 * The functions of PHP are those of the PHP that runs the extension.
 *
 * Ported from `NativeFunctionCasingFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NativeFunctionCasingRule extends AbstractFunctionCallRule
{
    protected function fixerName(): string
    {
        return 'native_function_casing';
    }

    protected function name(): string
    {
        return 'Native function casing';
    }

    protected function message(): string
    {
        return 'Write the name of a PHP function in its own casing.';
    }

    protected function safety(): Safety
    {
        return Safety::Safe;
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $native = [];
        foreach (get_defined_functions()['internal'] as $function) {
            $native[strtolower($function)] = $function;
        }

        foreach ($calls->all() as $call) {
            $name = isset($native[$call->function]) ? ($call->qualified ? '\\' : '').$native[$call->function] : null;
            if (null === $name || $calls->tokens->all[$call->name]->text === $name) {
                continue;
            }

            $rewrite = new Rewrite($calls->tokens);
            $rewrite->replace($call->name, $name);

            yield $call->name => $rewrite;
        }
    }
}
