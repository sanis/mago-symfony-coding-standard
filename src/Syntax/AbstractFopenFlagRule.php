<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/**
 * A rule that rewrites the mode of `fopen()`, where it is written as one string.
 * Unlike what {@see AbstractFunctionCallRule} says of its rules, the name of the
 * function stays. Two such fixes of one call overlap at the mode, so Mago applies
 * one per pass.
 *
 * Ported from `AbstractFopenFlagFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
abstract class AbstractFopenFlagRule extends AbstractFunctionCallRule
{
    /** The mode to write instead of a valid one, or null to leave it. */
    abstract protected function mode(string $mode): ?string;

    final protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        foreach ($calls->named('fopen') as $call) {
            $count = count($call->arguments);
            if ($count < 2 || $count > 4) {
                continue;
            }

            $argument = Arguments::token($tokens, $call, 1);
            if (null === $argument || !$tokens->is($argument, T_CONSTANT_ENCAPSED_STRING)) {
                continue;
            }

            // The quote, with a `b` or `B` before it in a binary string.
            preg_match('/^([bB]?[\'"])(.*)[\'"]$/s', $tokens->all[$argument]->text, $parts);
            if ([] === $parts || !self::isValid($parts[2])) {
                continue;
            }

            $mode = $this->mode($parts[2]);
            if (null === $mode || $mode === $parts[2]) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($argument, $parts[1].$mode.substr($parts[1], -1));

            yield $call->name => $rewrite;
        }
    }

    /** As PHP-CS-Fixer: each flag once, and `+` only after `a`, `c`, `r`, `w` or `x`. */
    private static function isValid(string $mode): bool
    {
        if (strlen($mode) > 13 || 1 !== preg_match('/^[abcertwx](?:[abcertwx]|(?<=[acrwx])\+)*$/D', $mode)) {
            return false;
        }

        $flags = str_split(str_replace('+', '', $mode));

        return count($flags) === count(array_unique($flags));
    }
}
