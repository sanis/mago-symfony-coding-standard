<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Imports\Buffer;
use Sanis\MagoSymfony\Imports\GlobalImports;
use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\Arguments;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Rewrite;

/**
 * PHP-CS-Fixer `native_function_invocation`: in a namespace, the functions PHP
 * compiles to faster code are called with a leading `\`, and every other global
 * function without. This is Symfony's set of options.
 *
 * Ported from `NativeFunctionInvocationFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NativeFunctionInvocationRule extends AbstractFunctionCallRule
{
    /** PHP-CS-Fixer's `@compiler_optimized`. */
    private const COMPILER_OPTIMIZED = [
        'array_key_exists',
        'array_slice',
        'assert',
        'boolval',
        'call_user_func',
        'call_user_func_array',
        'chr',
        'constant',
        'count',
        'define',
        'defined',
        'dirname',
        'doubleval',
        'extension_loaded',
        'floatval',
        'func_get_args',
        'func_num_args',
        'function_exists',
        'get_called_class',
        'get_class',
        'gettype',
        'in_array',
        'ini_get',
        'intval',
        'is_array',
        'is_bool',
        'is_callable',
        'is_double',
        'is_float',
        'is_int',
        'is_integer',
        'is_long',
        'is_null',
        'is_object',
        'is_real',
        'is_resource',
        'is_scalar',
        'is_string',
        'ord',
        'sizeof',
        'sprintf',
        'strlen',
        'strval',
    ];

    protected function fixerName(): string
    {
        return 'native_function_invocation';
    }

    protected function name(): string
    {
        return 'Native function invocation';
    }

    protected function message(): string
    {
        return 'In a namespace, add `\\` to calls PHP compiles specially, and to no others.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $importsGlobals = null;
        foreach ($calls->namespaces() as [$start, $end, $global]) {
            foreach ($calls->all() as $call) {
                if ($call->name < $start || $call->name > $end) {
                    continue;
                }

                $qualified = !$global && in_array($call->function, self::COMPILER_OPTIMIZED, true);
                if (
                    $qualified === $call->qualified
                    || !$qualified
                    && !$calls->reachesGlobal($call->name, $call->function)
                    || Arguments::isAssignedByReference($calls->tokens, $call)
                ) {
                    continue;
                }

                if (
                    !$qualified
                    && $calls->importsUnderItsOwnName($call->function)
                    && ($importsGlobals ??= GlobalImports::apply(new Buffer(implode('', array_column($calls->tokens->all, 'text')))))
                ) {
                    continue;
                }

                $text = $calls->tokens->all[$call->name]->text;
                $rewrite = new Rewrite($calls->tokens);
                $rewrite->replace($call->name, $qualified ? '\\'.$text : substr($text, 1));

                yield $call->name => $rewrite;
            }
        }
    }
}
