<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\OptInRuleInterface;
use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Rewrite;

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
        foreach ($calls->named('mt_getrandmax', 'mt_rand', 'mt_srand', 'rand') as $call) {
            $count = count($call->arguments);
            $name = match ($call->function) {
                'mt_getrandmax' => 0 === $count ? 'getrandmax' : null,
                'mt_srand' => $count <= 1 ? 'srand' : null,
                default => 0 === $count || 2 === $count ? 'random_int' : null,
            };
            if (null === $name || !$call->hasOnlyPlainArguments()) {
                continue;
            }

            $bounds = 0 === $count && 'random_int' === $name;
            $functions = $bounds ? [$name, 'getrandmax'] : [$name];
            if ($calls->declaresGlobally($call->function, ...$functions)) {
                continue;
            }

            foreach ($functions as $function) {
                if (!$call->qualified && !$calls->reachesGlobal($call->name, $function)) {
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
}
