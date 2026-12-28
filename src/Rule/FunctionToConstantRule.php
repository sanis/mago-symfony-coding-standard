<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\Arguments;
use Sanis\MagoSymfony\Syntax\ConstantNames;
use Sanis\MagoSymfony\Syntax\FunctionCall;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `function_to_constant`: `pi()` becomes `M_PI`, `phpversion()`
 * `PHP_VERSION`, `php_sapi_name()` `PHP_SAPI`, `get_class()` `self::class`, and
 * `get_class($this)` and `get_called_class()` `static::class`.
 *
 * Unlike PHP-CS-Fixer it leaves a call that is used further, one whose constant
 * the file declares or imports under the same name, and one directly in a named
 * function outside classes, where `self` and `static` do not compile.
 *
 * Ported from `FunctionToConstantFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class FunctionToConstantRule extends AbstractFunctionCallRule
{
    private const CONSTANTS = [
        'php_sapi_name' => 'PHP_SAPI',
        'phpversion' => 'PHP_VERSION',
        'pi' => 'M_PI',
    ];

    protected function fixerName(): string
    {
        return 'function_to_constant';
    }

    protected function name(): string
    {
        return 'Function to constant';
    }

    protected function message(): string
    {
        return 'Use the constant instead of the function call.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        foreach ($calls->named('get_class', 'get_called_class', ...array_keys(self::CONSTANTS)) as $call) {
            if (Arguments::isUsedFurther($tokens, $call) || Arguments::isAssignedByReference($tokens, $call)) {
                continue;
            }

            $replacement = $this->replacement($tokens, $call);
            if (null === $replacement) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            for ($i = $call->open; $i <= $call->close; ++$i) {
                if (!$tokens->all[$i]->isIgnorable()) {
                    $rewrite->delete($i);
                }
            }

            $rewrite->replace($call->name, $replacement);

            yield $call->name => $rewrite;
        }
    }

    private function replacement(Tokens $tokens, FunctionCall $call): ?string
    {
        $constant = self::CONSTANTS[$call->function] ?? null;
        if (null !== $constant) {
            if ([] !== $call->arguments || !$call->qualified && ConstantNames::isTaken($tokens, $constant)) {
                return null;
            }

            return ($call->qualified ? '\\' : '').$constant;
        }

        $replacement = match (true) {
            [] === $call->arguments => 'get_class' === $call->function ? 'self::class' : 'static::class',
            'get_class' === $call->function && $this->isOfThis($tokens, $call) => 'static::class',
            default => null,
        };

        return null === $replacement || $this->isInPlainFunction($tokens, $call->name) ? null : $replacement;
    }

    /** Whether the only argument is `$this`, in parentheses or not. */
    private function isOfThis(Tokens $tokens, FunctionCall $call): bool
    {
        if (1 !== count($call->arguments) || null !== $call->trailingComma) {
            return false;
        }

        [$first, $last] = Arguments::bounds($tokens, $call, 0);
        while ('(' === $tokens->all[$first]->text && $tokens->blockEnd($first) === $last) {
            $first = (int) $tokens->next($first);
            $last = (int) $tokens->previous($last);
        }

        return $first === $last && '$this' === strtolower($tokens->all[$first]->text);
    }

    /**
     * Whether the innermost closure, function or class body around a token is a
     * named function outside classes.
     */
    private function isInPlainFunction(Tokens $tokens, int $index): bool
    {
        $classes = CurrentFile::classBodies($tokens);
        $plain = false;
        for ($i = 0; $i < $index; ++$i) {
            if ($tokens->is($i, T_FN)) {
                $plain = $plain && !$this->isInArrowFunction($tokens, $i, $index);
            }

            // `Foo::class` is not a declaration.
            if (!$tokens->is($i, T_FUNCTION, T_CLASS, T_TRAIT, T_ENUM) || $tokens->is($tokens->previous($i), T_DOUBLE_COLON)) {
                continue;
            }

            $next = (int) $tokens->next($i);
            if ('&' === $tokens->all[$next]->text) {
                $next = (int) $tokens->next($next);
            }

            $named = false;
            // The arguments of an anonymous class may hold braces of their own.
            $from = '(' === $tokens->all[$next]->text ? $tokens->blockEnd($next) : $i;
            if ($tokens->is($i, T_FUNCTION) && '(' !== $tokens->all[$next]->text) {
                $parameters = $tokens->next($next);
                // Not so in `use function name;`.
                $named = null !== $parameters && '(' === $tokens->all[$parameters]->text;
                $from = $named ? $tokens->blockEnd($parameters) : null;
            }

            $open = null === $from ? null : $tokens->nextOf($from, '{');
            if (null !== $open && $open < $index && $index < $tokens->blockEnd($open)) {
                $plain = $named && !$classes->isMember($i);
            }
        }

        return $plain;
    }

    /** Whether a token is in the body of the arrow function at `$fn`, which no brace closes. */
    private function isInArrowFunction(Tokens $tokens, int $fn, int $index): bool
    {
        $parameters = $tokens->nextOf($fn, '(');
        $arrow = null === $parameters ? null : $tokens->blockEnd($parameters);
        while (null !== $arrow && !$tokens->is($arrow, T_DOUBLE_ARROW)) {
            $arrow = $tokens->next($arrow);
        }

        if (null === $arrow || $arrow >= $index) {
            return false;
        }

        $ternaries = 0;
        for ($i = $arrow + 1; $i < $index; ++$i) {
            if ($tokens->is($i, ord('('), ord('['), ord('{'), T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES, T_ATTRIBUTE)) {
                $end = $tokens->blockEnd($i);
                if (null === $end || $end > $index) {
                    return true;
                }

                $i = $end;
            } elseif ($tokens->is($i, ord('?'))) {
                ++$ternaries;
            } elseif (
                $tokens->is($i, ord(')'), ord(']'), ord('}'), ord(','), ord(';'), T_CLOSE_TAG)
                || $tokens->is($i, ord(':'))
                && 0 === $ternaries--
            ) {
                return false;
            }
        }

        return true;
    }
}
