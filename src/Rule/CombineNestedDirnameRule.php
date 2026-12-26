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
 * PHP-CS-Fixer `combine_nested_dirname`: `dirname(dirname($a))` becomes
 * `dirname($a, 2)`. Unlike PHP-CS-Fixer it combines only levels written as
 * plain decimal numbers, and leaves named arguments.
 *
 * Ported from `CombineNestedDirnameFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class CombineNestedDirnameRule extends AbstractFunctionCallRule
{
    protected function fixerName(): string
    {
        return 'combine_nested_dirname';
    }

    protected function name(): string
    {
        return 'Combine nested dirname';
    }

    protected function message(): string
    {
        return 'Pass the levels to one `dirname()` call instead of nesting calls.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        $byName = [];
        foreach ($calls->named('dirname') as $call) {
            if (null !== self::levels($tokens, $call)) {
                $byName[$call->name] = $call;
            }
        }

        $combined = [];
        foreach ($byName as $outer) {
            if (isset($combined[$outer->name])) {
                continue;
            }

            $inner = [];
            $call = $outer;
            while (true) {
                [$first, $last] = Arguments::bounds($tokens, $call, 0);
                $next = $byName[$first] ?? null;
                if (null === $next || $next->close !== $last) {
                    break;
                }

                $combined[$next->name] = true;
                $inner[] = $call = $next;
            }

            if ([] !== $inner) {
                yield $outer->name => $this->combine($tokens, $outer, $inner);
            }
        }
    }

    /** The levels a call goes up, or null when the call cannot be part of a combined one. */
    private static function levels(Tokens $tokens, FunctionCall $call): ?int
    {
        $count = count($call->arguments);
        if ($count < 1 || $count > 2 || !$call->hasOnlyPlainArguments()) {
            return null;
        }

        if (1 === $count) {
            return 1;
        }

        $levels = Arguments::token($tokens, $call, 1);

        return null !== $levels && 1 === preg_match('/^[1-9]\d{0,8}$/D', $tokens->all[$levels]->text)
            ? (int) $tokens->all[$levels]->text
            : null;
    }

    /** @param non-empty-list<FunctionCall> $inner */
    private function combine(Tokens $tokens, FunctionCall $outer, array $inner): Rewrite
    {
        $rewrite = new Rewrite($tokens);
        $total = (int) self::levels($tokens, $outer);
        foreach ($inner as $call) {
            $total += (int) self::levels($tokens, $call);

            $removed = [$call->name, $call->open];
            if (2 === count($call->arguments)) {
                $levels = (int) Arguments::token($tokens, $call, 1);
                $removed[] = (int) $tokens->previous($levels);
                $removed[] = $levels;
            }

            if (null !== $call->trailingComma) {
                $removed[] = $call->trailingComma;
            }

            $removed[] = $call->close;
            foreach ($removed as $index) {
                $rewrite->deleteWhitespaceBefore($index);
                $rewrite->delete($index);
            }
        }

        if (2 === count($outer->arguments)) {
            $rewrite->replace((int) Arguments::token($tokens, $outer, 1), (string) $total);
        } else {
            $rewrite->prepend($outer->close, (null === $outer->trailingComma ? ', ' : '').$total);
        }

        return $rewrite;
    }
}
