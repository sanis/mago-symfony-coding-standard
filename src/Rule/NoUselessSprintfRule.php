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
 * PHP-CS-Fixer `no_useless_sprintf`: `sprintf($a)` with a format alone becomes
 * `$a`.
 *
 * Unlike PHP-CS-Fixer it leaves a format written with a `%`, a call that is
 * used further, and any call in a function or property hook that returns by
 * reference, and it keeps the parentheses of an expression next to another
 * operator.
 *
 * Ported from `NoUselessSprintfFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoUselessSprintfRule extends AbstractFunctionCallRule
{
    /** A variable, a literal or a name, which members, offsets and calls may follow. */
    private const OPERANDS = [
        T_VARIABLE,
        T_STRING,
        T_NAME_QUALIFIED,
        T_NAME_FULLY_QUALIFIED,
        T_STATIC,
        T_CONSTANT_ENCAPSED_STRING,
        T_LNUMBER,
        T_DNUMBER,
        T_CLASS_C,
        T_DIR,
        T_FILE,
        T_FUNC_C,
        T_LINE,
        T_METHOD_C,
        T_NS_C,
        T_TRAIT_C,
    ];

    protected function fixerName(): string
    {
        return 'no_useless_sprintf';
    }

    protected function name(): string
    {
        return 'No useless sprintf';
    }

    protected function message(): string
    {
        return 'Drop `sprintf()` when it gets nothing to put into the format.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        $byName = [];
        foreach ($calls->named('sprintf') as $call) {
            if ($this->isUseless($tokens, $call)) {
                $byName[$call->name] = $call;
            }
        }

        $covered = -1;
        foreach ($byName as $outer) {
            // Left to the next pass, when what surrounds it is known.
            if ($outer->name < $covered) {
                continue;
            }

            $covered = $outer->close;
            $nest = [$outer];
            $call = $outer;
            while (true) {
                [$first, $last] = Arguments::bounds($tokens, $call, 0);
                $next = $byName[$first] ?? null;
                if (null === $next || $next->close !== $last) {
                    break;
                }

                $nest[] = $call = $next;
            }

            yield $outer->name => $this->unwrap($tokens, $nest);
        }
    }

    private function isUseless(Tokens $tokens, FunctionCall $call): bool
    {
        if (
            1 !== count($call->arguments)
            || !$call->hasOnlyPlainArguments()
            || Arguments::isUsedFurther($tokens, $call)
            || Arguments::isAssignedByReference($tokens, $call)
            || $tokens->is($tokens->next($call->close), ord('['), ord('{'))
            || $this->isInBodyReturningByReference($tokens, $call->name)
        ) {
            return false;
        }

        [$start, $end] = $call->arguments[0];
        for ($i = $start; $i <= $end; ++$i) {
            // A `%` as it is or escaped, which `sprintf()` would read.
            if (
                $tokens->is($i, T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE)
                && 1 === preg_match('/%|\\\\(?:x25|0?45|u\{0*25\})/i', $tokens->all[$i]->text)
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether a call is in a function, arrow function or property hook that
     * returns or yields by reference, where a variable in place of the call
     * could be written to from outside.
     */
    private function isInBodyReturningByReference(Tokens $tokens, int $call): bool
    {
        for ($i = 0; $i < $call; ++$i) {
            if ('&' !== $tokens->all[$i]->text) {
                continue;
            }

            $name = (int) $tokens->next($i);
            $isGetHook = 'get' === strtolower($tokens->all[$name]->text) && $tokens->is($tokens->next($name), ord('{'), T_DOUBLE_ARROW);
            if (!$isGetHook && !$tokens->is($tokens->previous($i), T_FUNCTION, T_FN)) {
                continue;
            }

            // The body follows the parameters, `use` and the return type.
            for ($body = $name; null !== $body && !$tokens->is($body, ord('{'), T_DOUBLE_ARROW, ord(';')); $body = $tokens->next($body)) {
                if ($tokens->is($body, ord('('))) {
                    $body = $tokens->blockEnd($body) ?? $body;
                }
            }

            if (null === $body || $call < $body || $tokens->is($body, ord(';'))) {
                continue;
            }

            if ($call < ($tokens->is($body, ord('{')) ? $tokens->blockEnd($body) : $this->arrowBodyEnd($tokens, $body))) {
                return true;
            }
        }

        return false;
    }

    /** What ends the expression after the `=>` of an arrow function or hook. */
    private function arrowBodyEnd(Tokens $tokens, int $arrow): ?int
    {
        for ($i = $tokens->next($arrow); null !== $i; $i = $tokens->next($i)) {
            if ($tokens->is($i, ord(')'), ord(']'), ord('}'), ord(','), ord(';'), T_CLOSE_TAG)) {
                return $i;
            }

            if ($tokens->is($i, ord('('), ord('['), ord('{'), T_ATTRIBUTE, T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES)) {
                $i = $tokens->blockEnd($i) ?? $i;
            }
        }

        return null;
    }

    /** @param non-empty-list<FunctionCall> $nest each call the whole argument of the one before */
    private function unwrap(Tokens $tokens, array $nest): Rewrite
    {
        $outer = $nest[0];
        $innermost = $nest[array_key_last($nest)];
        [$first, $last] = Arguments::bounds($tokens, $innermost, 0);

        $before = $this->before($tokens, $outer->name);
        $after = $tokens->next($outer->close);
        $keep = !$this->isOperand($tokens, $first, $last) && !$this->standsAlone($tokens, $before, $after, $first, $last);

        $rewrite = new Rewrite($tokens);
        // Every token of the call, and what closes around it, changed or not:
        // no other fix may then decide in the same pass what surrounds the result.
        $from = null !== $before && '(' === $tokens->all[$before]->text ? $before : $outer->name;
        $closes = $tokens->is($after, ord(')')) || $tokens->is($after, ord(',')) && $tokens->is($tokens->next((int) $after), ord(')'));
        $to = $closes ? (int) $after : $outer->close;
        for ($i = $from; $i <= $to; ++$i) {
            $rewrite->replace($i, $tokens->all[$i]->text);
        }

        foreach ($nest as $call) {
            $rewrite->delete($call->name);
            if ($keep && $call === $innermost) {
                $removed = null === $call->trailingComma ? [] : [$call->trailingComma];
            } else {
                $removed = null === $call->trailingComma ? [$call->open, $call->close] : [$call->open, $call->trailingComma, $call->close];
            }

            $rewrite->delete(...$removed);
        }

        // `'a'.sprintf(1)` must not become the number `.1`, nor `sprintf(1).'a'` `1.`.
        if (!$keep && $tokens->is($first, T_LNUMBER, T_DNUMBER) && null !== $before && '.' === $tokens->all[$before]->text) {
            $rewrite->prepend($first, ' ');
        }

        if (!$keep && $tokens->is($last, T_LNUMBER, T_DNUMBER) && null !== $after && '.' === $tokens->all[$after]->text) {
            $rewrite->append($last, ' ');
        }

        return $rewrite;
    }

    /** Whether no operator around an expression can take a part of it. */
    private function isOperand(Tokens $tokens, int $first, int $last): bool
    {
        if ('(' === $tokens->all[$first]->text) {
            return $tokens->blockEnd($first) === $last;
        }

        // A string with variables in it.
        if (str_ends_with($tokens->all[$first]->text, '"') && !$tokens->is($first, T_CONSTANT_ENCAPSED_STRING)) {
            return $this->stringEnd($tokens, $first) === $last;
        }

        if (!$tokens->is($first, ...self::OPERANDS)) {
            return false;
        }

        for ($i = $tokens->next($first); null !== $i && $i <= $last; $i = $tokens->next($i)) {
            if ($tokens->is($i, ord('('), ord('['), ord('{'))) {
                $i = $tokens->blockEnd($i) ?? $last;
            } elseif ($tokens->is($i, T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)) {
                $member = $tokens->next($i);
                // A `{...}` or `$` member is read by the next round.
                if (null !== $member && '{' !== $tokens->all[$member]->text) {
                    $i = $member;
                }
            } else {
                return false;
            }
        }

        return true;
    }

    /** The quote closing the one at `$open`. */
    private function stringEnd(Tokens $tokens, int $open): ?int
    {
        for ($i = $open + 1; isset($tokens->all[$i]); ++$i) {
            if ($tokens->is($i, T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES)) {
                $i = $tokens->blockEnd($i) ?? $i;
            } elseif ($tokens->is($i, ord('"'))) {
                return $i;
            }
        }

        return null;
    }

    /** Whether the call is a whole expression, so that its argument may take its place. */
    private function standsAlone(Tokens $tokens, ?int $before, ?int $after, int $first, int $last): bool
    {
        $weak = Precedence::needsParentheses($tokens, $first, $last, Precedence::WEAKER_THAN_ASSIGNMENT);
        $opens =
            null === $before
            || $tokens->is($before, T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO, T_RETURN, T_ECHO, T_CASE, ord('('), ord('['), ord(','), ord(';'), ord('{'), ord('}'))
            || $tokens->is($before, ord(':')) && $this->followsArgumentName($tokens, (int) $before)
            // `and`, `or`, `xor` and `yield` may take a part of what follows these.
            || !$weak && $tokens->is($before, ord('='), T_DOUBLE_ARROW, T_YIELD, T_PRINT, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, ...Tokens::COMPOUND_ASSIGNMENTS);
        // A statement that starts so is a declaration.
        if ($tokens->is($first, T_FUNCTION, T_ATTRIBUTE) || $tokens->is($first, T_STATIC) && !$tokens->is($tokens->next($first), T_DOUBLE_COLON)) {
            return false;
        }

        return (
            $opens
                && (
                    null === $after
                    || $tokens->is($after, T_CLOSE_TAG, ord(')'), ord(']'), ord(','), ord(';'), ord('}'))
                    || !$weak
                    && $tokens->is($after, T_DOUBLE_ARROW)
                    || $tokens->is($after, ord(':'))
                    && $tokens->is($before, T_CASE)
                )
        );
    }

    private function followsArgumentName(Tokens $tokens, int $colon): bool
    {
        $name = $tokens->previous($colon);

        return (
            null !== $name
                && $tokens->is($tokens->previous($name), ord('('), ord(','))
                && 1 === preg_match('/^[a-z_\x80-\xff][a-z0-9_\x80-\xff]*$/i', $tokens->all[$name]->text)
        );
    }
}
