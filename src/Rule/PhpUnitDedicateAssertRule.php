<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\OptInRuleInterface;
use Sanis\MagoSymfony\PhpUnit\TestClasses;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\FunctionCall;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PhpUnitDedicateAssertFixer at target 5.6, with the type names from
 * PhpUnitDedicateAssertInternalTypeFixer (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpUnitDedicateAssertRule extends AbstractTokenRule implements OptInRuleInterface
{
    private const TYPES = [
        'is_array' => 'Array',
        'is_bool' => 'Bool',
        'is_boolean' => 'Bool',
        'is_callable' => 'Callable',
        'is_double' => 'Float',
        'is_float' => 'Float',
        'is_int' => 'Int',
        'is_integer' => 'Int',
        'is_long' => 'Int',
        'is_numeric' => 'Numeric',
        'is_object' => 'Object',
        'is_real' => 'Float',
        'is_scalar' => 'Scalar',
        'is_string' => 'String',
    ];

    private const ASSERTIONS = [
        'array_key_exists' => ['assertArrayHasKey', 'assertArrayNotHasKey'],
        'file_exists' => ['assertFileExists', 'assertFileDoesNotExist'],
        'is_dir' => ['assertDirectoryExists', 'assertDirectoryDoesNotExist'],
        'is_infinite' => ['assertInfinite', 'assertFinite'],
        'is_nan' => ['assertNan', null],
        'is_null' => ['assertNull', 'assertNotNull'],
        'is_readable' => ['assertIsReadable', 'assertIsNotReadable'],
        'is_writable' => ['assertIsWritable', 'assertIsNotWritable'],
        'str_ends_with' => ['assertStringEndsWith', 'assertStringEndsNotWith'],
        'str_starts_with' => ['assertStringStartsWith', 'assertStringStartsNotWith'],
    ];

    protected function fixerName(): string
    {
        return 'php_unit_dedicate_assert';
    }

    protected function name(): string
    {
        return 'Dedicated PHPUnit assertions for predicates and counts';
    }

    protected function message(): string
    {
        return 'Use the PHPUnit assertion for this check.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $calls = null;
        foreach (TestClasses::assertions($tokens) as $index => $name) {
            $open = (int) $tokens->next($index);
            $first = $tokens->next($open);
            if (null === $first) {
                continue;
            }

            $calls ??= self::builtins(GlobalFunctionCalls::of($file->contents));
            $rewrite = match ($name) {
                'asserttrue', 'assertfalse' => $this->predicate($tokens, $index, $first, 'asserttrue' === $name, $calls[$first] ?? null),
                'assertsame', 'assertequals', 'assertnotsame', 'assertnotequals' => $this->countAssertion($tokens, $index, $first, str_contains($name, 'not'), $calls),
                default => null,
            };
            if (null !== $rewrite) {
                yield $index => $rewrite;
            }
        }
    }

    /** @return array<int, FunctionCall> */
    private static function builtins(GlobalFunctionCalls $calls): array
    {
        $names = CurrentFile::declarations($calls->tokens);
        $builtins = [];
        foreach ($calls->named('count', 'sizeof', ...array_keys(self::TYPES), ...array_keys(self::ASSERTIONS)) as $call) {
            if ($calls->declaresGlobally($call->function) || !$call->qualified && $calls->declaresInNamespace($names, $call->name, $call->function)) {
                continue;
            }

            $builtins[$call->name] = $call;
        }

        return $builtins;
    }

    /** @param array<int, FunctionCall> $calls */
    private function countAssertion(Tokens $tokens, int $index, int $first, bool $negative, array $calls): ?Rewrite
    {
        $comma = $tokens->next($first);
        if (!$tokens->is($first, T_VARIABLE, T_LNUMBER) || !$tokens->is($comma, ',')) {
            return null;
        }

        $call = $calls[$tokens->next((int) $comma)] ?? null;
        if (null === $call || !in_array($call->function, ['count', 'sizeof'], true)) {
            return null;
        }

        return $this->unwrap($tokens, $index, $negative ? 'assertNotCount' : 'assertCount', $call);
    }

    private function predicate(Tokens $tokens, int $index, int $first, bool $positive, ?FunctionCall $call): ?Rewrite
    {
        if ($tokens->is($first, T_EMPTY)) {
            $open = (int) $tokens->next($first);
            $close = $tokens->blockEnd($open);
            if (null === $close || !$tokens->is($tokens->next($close), ')', ',')) {
                return null;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, $positive ? 'assertEmpty' : 'assertNotEmpty');
            $rewrite->delete($first, $open, $close);

            return $rewrite;
        }

        if (null === $call) {
            return $this->instanceOfAssertion($tokens, $index, $first, $positive);
        }

        $type = self::TYPES[$call->function] ?? null;
        $name = null === $type
            ? self::ASSERTIONS[$call->function][$positive ? 0 : 1] ?? null
            : ($positive ? 'assertIs' : 'assertIsNot').$type;

        return null === $name ? null : $this->unwrap($tokens, $index, $name, $call);
    }

    private function unwrap(Tokens $tokens, int $index, string $name, FunctionCall $call): ?Rewrite
    {
        $swap = in_array($call->function, ['str_ends_with', 'str_starts_with'], true);
        $arity = $swap || 'array_key_exists' === $call->function ? 2 : 1;
        if (count($call->arguments) !== $arity || !$call->hasOnlyPlainArguments() || !$tokens->is($tokens->next($call->close), ')', ',')) {
            return null;
        }

        $rewrite = new Rewrite($tokens);
        $rewrite->replace($index, $name);
        $rewrite->delete($call->name, $call->open, $call->close);
        if (null !== $call->trailingComma) {
            $rewrite->delete($call->trailingComma);
            $rewrite->deleteWhitespaceAfter($call->trailingComma);
        }

        if (isset(self::TYPES[$call->function])) {
            // The upstream internal-type fixer replaces everything up to the value.
            $rewrite->replace($index, $name.'(');
            $rewrite->delete(...range($index + 1, (int) $tokens->next($call->open) - 1));
        } elseif ($swap) {
            [[$start, $end], [$second, $last]] = $call->arguments;
            // Leading whitespace belongs to the argument list, not the value being moved.
            if ($tokens->is($start, T_WHITESPACE)) {
                ++$start;
            }

            $haystack = implode('', array_column(array_slice($tokens->all, $start, $end - $start + 1), 'text'));
            $needle = implode('', array_column(array_slice($tokens->all, $second, $last - $second + 1), 'text'));
            $rewrite->delete(...range($start, $last));
            $rewrite->replace($start, ltrim($needle).', '.ltrim($haystack));
        }

        return $rewrite;
    }

    private function instanceOfAssertion(Tokens $tokens, int $index, int $first, bool $positive): ?Rewrite
    {
        $negated = $tokens->is($first, '!');
        $variable = $negated ? (int) $tokens->next($first) : $first;
        $operator = $tokens->next($variable);
        if (!$tokens->is($variable, T_VARIABLE) || !$tokens->is($operator, T_INSTANCEOF)) {
            return null;
        }

        $class = (int) $tokens->next((int) $operator);
        $end = $tokens->next($class);
        if (!$tokens->is($class, T_VARIABLE, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_STATIC) || null === $end || !$tokens->is($end, ',', ')')) {
            return null;
        }

        $target = $tokens->all[$class]->text.($tokens->is($class, T_VARIABLE) ? '' : '::class');
        $rewrite = new Rewrite($tokens);
        $rewrite->replace($index, $positive !== $negated ? 'assertInstanceOf' : 'assertNotInstanceOf');
        $rewrite->replace($first, $target.', '.$tokens->all[$variable]->text);
        for ($i = $first + 1; $i < $end; ++$i) {
            if (!$tokens->is($i, T_COMMENT, T_DOC_COMMENT)) {
                if ($tokens->is($i, T_WHITESPACE)) {
                    $rewrite->deleteWhitespaceBefore($i + 1);
                } else {
                    $rewrite->delete($i);
                }
            }
        }

        return $rewrite;
    }
}
