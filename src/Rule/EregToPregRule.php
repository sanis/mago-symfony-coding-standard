<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\Arguments;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Rewrite;

/**
 * PHP-CS-Fixer `ereg_to_preg`: `ereg('a', $s)` becomes `preg_match('/a/D', $s)`,
 * and likewise for the other functions of the removed `ereg` extension, where
 * the pattern is a plain string that `preg` accepts.
 *
 * Ported from `EregToPregFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class EregToPregRule extends AbstractFunctionCallRule
{
    /** The function to call instead, and the modifier it needs. */
    private const FUNCTIONS = [
        'ereg' => ['preg_match', ''],
        'eregi' => ['preg_match', 'i'],
        'ereg_replace' => ['preg_replace', ''],
        'eregi_replace' => ['preg_replace', 'i'],
        'split' => ['preg_split', ''],
        'spliti' => ['preg_split', 'i'],
    ];

    private const DELIMITERS = ['/', '#', '!'];

    protected function fixerName(): string
    {
        return 'ereg_to_preg';
    }

    protected function name(): string
    {
        return 'ereg to preg';
    }

    protected function message(): string
    {
        return 'Use a `preg_*()` function instead of a removed `ereg` one.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        foreach ($calls->named(...array_keys(self::FUNCTIONS)) as $call) {
            [$function, $modifier] = self::FUNCTIONS[$call->function];
            if ([] === $call->arguments || !$call->hasOnlyPlainArguments() || Arguments::isAssignedByReference($tokens, $call)) {
                continue;
            }

            $pattern = Arguments::token($tokens, $call, 0);
            if (
                null === $pattern
                || !$tokens->is($pattern, T_CONSTANT_ENCAPSED_STRING)
                || $calls->declaresGlobally($call->function, $function)
                || !$call->qualified
                && !$calls->reachesGlobal($call->name, $function)
            ) {
                continue;
            }

            preg_match('/^([bB]?[\'"])(.*)[\'"]$/s', $tokens->all[$pattern]->text, $parts);
            if ([] === $parts) {
                continue;
            }

            $delimiter = self::delimiter($parts[2]);
            $preg = $delimiter.addcslashes($parts[2], $delimiter).$delimiter.'D'.$modifier;
            // A warning would end up in the output of the worker.
            if (false === @preg_match($preg.'u', '') && false === @preg_match($preg, '')) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($call->name, ($call->qualified ? '\\' : '').$function);
            $rewrite->replace($pattern, $parts[1].$preg.substr($parts[1], -1));

            yield $call->name => $rewrite;
        }
    }

    /** The first delimiter the pattern does not hold, or else the one it holds least. */
    private static function delimiter(string $pattern): string
    {
        $counts = [];
        foreach (self::DELIMITERS as $delimiter) {
            $counts[$delimiter] = substr_count($pattern, $delimiter);
        }

        // Sorting is stable, so of two equal counts the preferred delimiter stays first.
        asort($counts);

        return (string) array_key_first($counts);
    }
}
