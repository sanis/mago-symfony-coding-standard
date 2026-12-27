<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\Arguments;
use Sanis\MagoSymfony\Syntax\FunctionCall;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Precedence;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `modernize_types_casting`: `intval($a)` becomes `(int) $a`, and
 * so for `floatval`, `doubleval`, `strval` and `boolval`.
 *
 * Ported from `ModernizeTypesCastingFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class ModernizeTypesCastingRule extends AbstractFunctionCallRule
{
    private const CASTS = ['intval' => '(int)', 'floatval' => '(float)', 'doubleval' => '(float)', 'strval' => '(string)', 'boolval' => '(bool)'];

    protected function fixerName(): string
    {
        return 'modernize_types_casting';
    }

    protected function name(): string
    {
        return 'Modernize types casting';
    }

    protected function message(): string
    {
        return 'Cast with `(int)`, `(float)`, `(string)` or `(bool)` instead of calling a function.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        // The powers `pow_to_exponentiation` rewrites.
        $powers = array_values(array_filter($calls->named('pow'), static fn (FunctionCall $power): bool => !Arguments::isAssignedByReference($tokens, $power)));
        foreach ($calls->named(...array_keys(self::CASTS)) as $call) {
            if (1 !== count($call->arguments) || !$call->hasOnlyPlainArguments() || Arguments::isAssignedByReference($tokens, $call)) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $end = $call->close;
            if (null !== $call->trailingComma) {
                $rewrite->deleteWhitespaceAfter($call->trailingComma);
                $rewrite->delete($call->trailingComma);
                $end = $call->trailingComma;
            }

            $wrap =
                Precedence::splits($tokens, null, $tokens->next($call->close), Precedence::CAST)
                // `**`, which `pow_to_exponentiation` puts here, binds tighter than a cast.
                || $this->isBase($tokens, $call, $powers);

            $rewrite->replace($call->name, ($wrap ? '(' : '').self::CASTS[$call->function].' ');
            if ($this->isOneToken($tokens, $call->open, $end)) {
                $rewrite->deleteWhitespaceBefore($call->close);
                $rewrite->delete($call->close);
                $rewrite->deleteWhitespaceBefore($call->open);
                $rewrite->deleteWhitespaceAfter($call->open);
                $rewrite->delete($call->open);
            } else {
                $rewrite->deleteWhitespaceAfter($call->name);
            }

            if ($wrap) {
                $rewrite->append($call->close, ')');
            }

            yield $call->name => $rewrite;
        }
    }

    /** Whether only one thing is between two tokens, as PHP-CS-Fixer counts, to which `\A` is two. */
    private function isOneToken(Tokens $tokens, int $from, int $until): bool
    {
        $count = 0;
        for ($i = $from + 1; $i < $until; ++$i) {
            if ($tokens->is($i, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE)) {
                $count += 2;
            } elseif (!$tokens->is($i, T_WHITESPACE)) {
                ++$count;
            }
        }

        return $count <= 1;
    }

    /** @param list<FunctionCall> $powers */
    private function isBase(Tokens $tokens, FunctionCall $call, array $powers): bool
    {
        $after = $tokens->next($call->close);
        $before = $this->before($tokens, $call->name);
        // `pow_to_exponentiation` adds no parentheses for a leading `+`.
        if (null !== $before && '+' === $tokens->all[$before]->text) {
            $before = $this->before($tokens, $before);
        }

        if (null === $after || ',' !== $tokens->all[$after]->text) {
            return false;
        }

        foreach ($powers as $power) {
            if ($power->open === $before) {
                return true;
            }
        }

        return false;
    }
}
