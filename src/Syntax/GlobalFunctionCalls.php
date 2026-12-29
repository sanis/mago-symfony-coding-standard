<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

use Sanis\MagoSymfony\CurrentFile;

/**
 * The calls of one file that reach a global function, as PHP-CS-Fixer decides it.
 *
 * A call is not one when it goes to a method, a static method, a constructor, an
 * attribute, a qualified name, a function imported from elsewhere, or a function
 * the namespace of the call declares in this file. First-class callables and
 * partial applications are no calls, only usages. Functions other files declare
 * are unknown.
 *
 * Mago resolves imports, but says nothing of the functions a namespace declares,
 * and the rules that need this rewrite tokens, so this works on tokens.
 *
 * Ported from `FunctionsAnalyzer::isGlobalFunctionCall` and
 * `isGlobalFunctionUsage` (MIT, see
 * THIRD_PARTY_NOTICES.md).
 */
final class GlobalFunctionCalls
{
    private static ?self $last = null;

    private static ?string $lastCode = null;

    /** @var list<array{int, int, bool}> first and last token, and whether it is the global namespace */
    private array $namespaces = [];

    /** @var list<array{int, string}> token and lowercased name of each function outside classes */
    private array $declarations = [];

    /** @var list<array{int, string, string}> token, alias and full name of each function import */
    private array $imports = [];

    /** @var array<int, true> name tokens of attributes */
    private array $attributes = [];

    /** @var array<int, FunctionCall> by name token */
    private array $calls = [];

    /** @var array<int, true> name tokens of calls, first-class callables and partial applications */
    private array $usages = [];

    public function __construct(
        public readonly Tokens $tokens,
    ) {
        $this->analyse();
        foreach ($tokens->all as $index => $token) {
            $call = $this->callAt($index);
            if (null !== $call) {
                $this->calls[$index] = $call;
            }
        }
    }

    /** The calls of one source file, kept until another is asked for, as every rule reads them. */
    public static function of(string $code): self
    {
        if (null === self::$last || self::$lastCode !== $code) {
            self::$last = new self(CurrentFile::tokens($code));
            self::$lastCode = $code;
        }

        return self::$last;
    }

    /** @return list<FunctionCall> in source order */
    public function all(): array
    {
        return array_values($this->calls);
    }

    /**
     * @return list<int> the name tokens that reach a global function, those of
     *                   first-class callables and partial applications included
     */
    public function usages(): array
    {
        return array_keys($this->usages);
    }

    /** @return list<FunctionCall> the calls of the functions with these lowercased names */
    public function named(string ...$names): array
    {
        return array_values(array_filter(
            $this->calls,
            static fn (FunctionCall $call): bool => in_array($call->function, $names, true),
        ));
    }

    /** @return list<array{int, int, bool}> first and last token of each namespace, and whether it is the global one */
    public function namespaces(): array
    {
        return [] === $this->namespaces ? [[0, count($this->tokens->all) - 1, true]] : $this->namespaces;
    }

    /** Whether the file declares a global function of one of these lowercased names. */
    public function declaresGlobally(string ...$functions): bool
    {
        foreach ($this->namespaces() as [$start, $end, $global]) {
            foreach ($this->declarations as [$at, $declared]) {
                if ($global && $at >= $start && $at <= $end && in_array($declared, $functions, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function declaresInNamespace(int $index, string ...$functions): bool
    {
        $namespace = $this->namespaceAt($index);
        if (null === $namespace) {
            return false;
        }

        foreach ($this->declarations as [$at, $declared]) {
            if (in_array($declared, $functions, true) && 0 === strcasecmp($namespace, (string) $this->namespaceAt($at))) {
                return true;
            }
        }

        return false;
    }

    private function namespaceAt(int $index): ?string
    {
        foreach ($this->namespaces as [$start, $end, $global]) {
            if (!$global && $index >= $start && $index <= $end) {
                return $this->tokens->all[(int) $this->tokens->next($start)]->text;
            }
        }

        return null;
    }

    private function analyse(): void
    {
        $tokens = $this->tokens;
        $classesEnd = -1;
        for ($index = 0, $count = count($tokens->all); $index < $count; ++$index) {
            $token = $tokens->all[$index];

            if ($token->is(T_NAMESPACE)) {
                $this->addNamespace($index);
            } elseif ($token->is(T_ATTRIBUTE)) {
                $this->addAttributes($index);
            } elseif ($token->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM])) {
                $classesEnd = max($classesEnd, $this->classEnd($index) ?? -1);
            } elseif ($token->is(T_USE) && $index > $classesEnd) {
                // Not a trait use, and not a closure's `use (...)`.
                $next = $tokens->next($index);
                if (null !== $next && '(' !== $tokens->all[$next]->text) {
                    $index = $this->addImports($index);
                }
            } elseif ($token->is(T_FUNCTION) && $index > $classesEnd) {
                $name = $tokens->next($index);
                if (null !== $name && '&' === $tokens->all[$name]->text) {
                    $name = $tokens->next($name);
                }

                if (null !== $name && $tokens->is($name, T_STRING)) {
                    $this->declarations[] = [$name, strtolower($tokens->all[$name]->text)];
                }
            }
        }
    }

    private function addNamespace(int $index): void
    {
        $tokens = $this->tokens;
        $next = $tokens->next($index);
        if (null === $next) {
            return;
        }

        $named = '{' !== $tokens->all[$next]->text;
        $open = $named ? $tokens->next($next) : $next;
        $braced = null !== $open && '{' === $tokens->all[$open]->text;
        $last = array_key_last($this->namespaces);
        if (null !== $last && $this->namespaces[$last][1] >= $index) {
            $this->namespaces[$last][1] = $index - 1;
        }

        $end = $braced ? $tokens->blockEnd($open) : null;
        $this->namespaces[] = [$index, $end ?? count($tokens->all) - 1, !$named];
    }

    private function addAttributes(int $open): void
    {
        $tokens = $this->tokens;
        $end = $tokens->blockEnd($open);
        for ($i = $open; null !== $i && $i < $end; $i = $tokens->next($i)) {
            $text = $tokens->all[$i]->text;
            if ('(' === $text || '[' === $text) {
                $i = $tokens->blockEnd($i) ?? $end;
            } elseif ($i === $open || ',' === $text) {
                $name = $tokens->next($i);
                if (null !== $name) {
                    $this->attributes[$name] = true;
                }
            }
        }
    }

    private function classEnd(int $index): ?int
    {
        $tokens = $this->tokens;
        // `Foo::class` is not a declaration.
        if ($tokens->is($tokens->previous($index), T_DOUBLE_COLON)) {
            return null;
        }

        for ($i = $tokens->next($index); null !== $i; $i = $tokens->next($i)) {
            $text = $tokens->all[$i]->text;
            if ('(' === $text) {
                // The arguments of an anonymous class.
                $i = $tokens->blockEnd($i);
                if (null === $i) {
                    return null;
                }
            } elseif ('{' === $text) {
                return $tokens->blockEnd($i);
            }
        }

        return null;
    }

    /** Reads one `use` statement and returns its last token. */
    private function addImports(int $index): int
    {
        $tokens = $this->tokens;
        $statementImportsFunctions = $tokens->is($tokens->next($index), T_FUNCTION);
        $importsFunction = $statementImportsFunctions;
        $prefix = '';
        $name = '';
        $alias = null;
        $afterAs = false;
        $last = $index;

        for ($i = $tokens->next($index); null !== $i; $i = $tokens->next($i)) {
            $token = $tokens->all[$i];
            $last = $i;
            $ends = ';' === $token->text || T_CLOSE_TAG === $token->id;
            if ($ends || ',' === $token->text || '}' === $token->text) {
                if ($importsFunction && '' !== $name) {
                    $full = ltrim($prefix.$name, '\\');
                    $parts = explode('\\', $full);
                    $this->imports[] = [$index, $alias ?? end($parts), $full];
                }

                if ($ends) {
                    break;
                }

                $name = '';
                $alias = null;
                $afterAs = false;
                $importsFunction = $statementImportsFunctions;
            } elseif ('{' === $token->text) {
                $prefix = $name;
                $name = '';
            } elseif ($token->is(T_AS)) {
                $afterAs = true;
            } elseif ($afterAs) {
                $alias = $token->text;
                $afterAs = false;
            } elseif ($token->is(T_FUNCTION)) {
                $importsFunction = true;
            } elseif (!$token->is(T_CONST)) {
                $name .= $token->text;
            }
        }

        return $last;
    }

    private function callAt(int $index): ?FunctionCall
    {
        $tokens = $this->tokens;
        $token = $tokens->all[$index];
        $qualified = $token->is(T_NAME_FULLY_QUALIFIED);
        if (!$token->is(T_STRING) && !($qualified && 1 === substr_count($token->text, '\\'))) {
            return null;
        }

        $open = $tokens->next($index);
        if (null === $open || '(' !== $tokens->all[$open]->text) {
            return null;
        }

        $function = strtolower(ltrim($token->text, '\\'));
        if (isset($this->attributes[$index]) || $this->isDeclarationOrMember($index, $function, $open)) {
            return null;
        }

        if (!$qualified && !$this->reachesGlobal($index, $function)) {
            return null;
        }

        $this->usages[$index] = true;

        return $this->describe($index, $function, $qualified, $open);
    }

    private function isDeclarationOrMember(int $index, string $function, int $open): bool
    {
        $tokens = $this->tokens;
        $previous = $tokens->previous($index);
        if (null === $previous) {
            return false;
        }

        if ($tokens->is($previous, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_STRING, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)) {
            return true;
        }

        // `function &name()`
        if ('&' === $tokens->all[$previous]->text && $tokens->is($tokens->previous($previous), T_FUNCTION)) {
            return true;
        }

        // A `set` property hook.
        if ('set' === $function && in_array($tokens->all[$previous]->text, ['{', ';', '}'], true)) {
            $close = $tokens->blockEnd($open);
            $after = null === $close ? null : $tokens->next($close);

            return null !== $after && ('{' === $tokens->all[$after]->text || $tokens->is($after, T_DOUBLE_ARROW));
        }

        return false;
    }

    public function importsUnderItsOwnName(string $function): bool
    {
        foreach ($this->imports as [, $name, $full]) {
            if (0 === strcasecmp($name, $function) && 0 === strcasecmp($full, $function)) {
                return true;
            }
        }

        return false;
    }

    public function reachesGlobal(int $index, string $function): bool
    {
        [$start, $end, $global] = [0, count($this->tokens->all) - 1, false];
        foreach ($this->namespaces() as $namespace) {
            if ($index >= $namespace[0] && $index <= $namespace[1]) {
                [$start, $end, $global] = $namespace;

                break;
            }
        }

        // In the global namespace a declared function is a global function.
        if (!$global) {
            foreach ($this->declarations as [$at, $declared]) {
                if ($at >= $start && $at <= $end && $declared === $function) {
                    return false;
                }
            }
        }

        foreach ($this->imports as [$at, $alias, $full]) {
            if ($at >= $start && $at <= $end && strtolower($alias) === $function) {
                return $alias === $full;
            }
        }

        return true;
    }

    /** Null for a first-class callable or a partial application, which call nothing. */
    private function describe(int $name, string $function, bool $qualified, int $open): ?FunctionCall
    {
        $tokens = $this->tokens;
        $close = $tokens->blockEnd($open);
        if (null === $close) {
            return null;
        }

        $arguments = [];
        $trailingComma = null;
        $plain = true;
        $start = $open + 1;
        for ($i = $start; $i <= $close; ++$i) {
            // By kind, not text: the literal parts of a string can read `,` or `(`.
            if ($i < $close && $tokens->is($i, ord('('), ord('['), ord('{'), T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES, T_ATTRIBUTE)) {
                $i = $tokens->blockEnd($i) ?? $close;

                continue;
            }

            if ($i < $close && !$tokens->is($i, ord(','))) {
                continue;
            }

            $first = $tokens->next($start - 1);
            if (null === $first || $first >= $i) {
                // Nothing between the parentheses, or after the last comma.
                $trailingComma = [] === $arguments ? null : $start - 1;

                break;
            }

            $second = (int) $tokens->next($first);
            $alone = $second >= $i;
            $named = !$alone && ':' === $tokens->all[$second]->text && 1 === preg_match('/^[a-z_\x80-\xff][a-z0-9_\x80-\xff]*$/i', $tokens->all[$first]->text);
            $value = $named ? $tokens->next($second) : $first;
            if (null !== $value && '?' === $tokens->all[$value]->text && $tokens->next($value) >= $i) {
                return null;
            }

            if ($alone && $tokens->is($first, T_ELLIPSIS)) {
                return null;
            }

            $plain = $plain && !$named && !$tokens->is($first, T_ELLIPSIS);
            $arguments[] = [$start, $i - 1];
            $start = $i + 1;
        }

        return new FunctionCall($name, $function, $qualified, $open, $close, $arguments, $trailingComma, $plain);
    }
}
