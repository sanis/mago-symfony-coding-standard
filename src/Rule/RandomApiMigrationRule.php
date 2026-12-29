<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\OptInRuleInterface;
use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\Arguments;
use Sanis\MagoSymfony\Syntax\FunctionCall;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/** Ported from RandomApiMigrationFixer (MIT, see THIRD_PARTY_NOTICES.md). */
final class RandomApiMigrationRule extends AbstractFunctionCallRule implements OptInRuleInterface
{
    protected function fixerName(): string
    {
        return 'random_api_migration';
    }

    protected function name(): string
    {
        return 'Random API migration';
    }

    protected function message(): string
    {
        return 'Use random_int(), getrandmax() or srand() for this call.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $names = null;
        foreach ($calls->named('mt_getrandmax', 'mt_rand', 'mt_srand', 'rand') as $call) {
            $count = count($call->arguments);
            $bounds = 0 === $count && 'rand' === $call->function;
            $name = match ($call->function) {
                'mt_getrandmax' => 0 === $count ? 'getrandmax' : null,
                'mt_srand' => $count <= 1 ? 'srand' : null,
                default => 2 === $count || $bounds ? 'random_int' : null,
            };
            if (null === $name || !$call->hasOnlyPlainArguments()) {
                continue;
            }

            if (2 === $count) {
                $min = $this->bound($calls->tokens, $call, 0);
                $max = $this->bound($calls->tokens, $call, 1);
                if (null !== $min && null !== $max && $min > $max) {
                    continue;
                }
            }

            $functions = $bounds ? [$name, 'getrandmax'] : [$name];
            $names ??= CurrentFile::declarations($calls->tokens);
            if ($calls->declaresGlobally($call->function, ...$functions) || !$call->qualified && $calls->declaresInNamespace($names, $call->name, $call->function, ...$functions)) {
                continue;
            }

            foreach ($functions as $function) {
                $reachesGlobal = $calls->reachesGlobal($call->name, $function);
                if (!$call->qualified && !$reachesGlobal) {
                    continue 2;
                }

                // NativeFunctionInvocationRule can remove the slash when the
                // local function is declared in another block of this namespace.
                if ($call->qualified && $reachesGlobal && $calls->declaresInNamespace($names, $call->name, $function)) {
                    continue 2;
                }
            }

            $rewrite = new Rewrite($calls->tokens);
            $prefix = $call->qualified ? '\\' : '';
            $rewrite->replace($call->name, $prefix.$name);
            if ($bounds) {
                $rewrite->append($call->open, '0, '.$prefix.'getrandmax()');
            }

            yield $call->name => $rewrite;
        }
    }

    private function bound(Tokens $tokens, FunctionCall $call, int $argument): ?int
    {
        [$first, $last] = Arguments::bounds($tokens, $call, $argument);
        $negative = false;
        while ($first < $last) {
            if ($tokens->is($first, '(') && $tokens->blockEnd($first) === $last) {
                $last = (int) $tokens->previous($last);
            } elseif ($tokens->is($first, '-')) {
                $negative = !$negative;
            } elseif (!$tokens->is($first, '+')) {
                return null;
            }

            $first = (int) $tokens->next($first);
        }

        if (!$tokens->is($first, T_LNUMBER)) {
            return null;
        }

        $literal = str_replace(['_', '0o', '0O'], ['', '0', '0'], $tokens->all[$first]->text);
        $value = intval($literal, 0);

        return $negative ? -$value : $value;
    }
}
