<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/**
 * The namespaces, imports and class-like bodies of one file.
 */
final class Declarations
{
    /** @var list<array{int, string|null}> token index and namespace name */
    private array $namespaces = [];

    /** @var array<string, string> lowercased alias to lowercased fully qualified name */
    private array $imports = [];

    /** @var array<string, true> lowercased aliases of the imported classes */
    private array $classAliases = [];

    /** @var list<array{int, int, string|null}> first and last token index, and name, of classes, interfaces and enums */
    private array $classes = [];

    public function __construct(Tokens $tokens)
    {
        $bodiesEnd = -1;
        foreach ($tokens->all as $index => $token) {
            if ($token->is(T_NAMESPACE)) {
                $name = $tokens->next($index);
                $this->namespaces[] = [
                    $index,
                    null !== $name && $tokens->is($name, T_STRING, T_NAME_QUALIFIED) ? $tokens->all[$name]->text : null,
                ];
            } elseif ($token->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM])) {
                $end = $this->addClassLike($tokens, $index);
                $bodiesEnd = max($bodiesEnd, $end ?? -1);
            } elseif ($token->is(T_USE) && $index > $bodiesEnd) {
                // Not a trait use (inside a body) and not a closure's `use (...)`.
                $next = $tokens->next($index);
                if (null !== $next && '(' !== $tokens->all[$next]->text) {
                    $this->addImport($tokens, $index);
                }
            }
        }
    }

    public function namespaceAt(int $index): ?string
    {
        $current = null;
        foreach ($this->namespaces as [$start, $name]) {
            if ($start > $index) {
                break;
            }

            $current = $name;
        }

        return $current;
    }

    /** The name of the named class, interface or enum around a token. */
    public function classAt(int $index): ?string
    {
        foreach ($this->classes as [$start, $end, $name]) {
            if ($index > $start && $index < $end) {
                return $name;
            }
        }

        return null;
    }

    /** @return array<string, string> */
    public function imports(): array
    {
        return $this->imports;
    }

    /** Whether an import gives a class, not a function or constant, this name. */
    public function importsClass(string $alias): bool
    {
        return isset($this->classAliases[strtolower($alias)]);
    }

    private function addClassLike(Tokens $tokens, int $index): ?int
    {
        $previous = $tokens->previous($index);
        // `Foo::class` is not a declaration.
        if ($tokens->is($previous, T_DOUBLE_COLON)) {
            return null;
        }

        // The arguments of an anonymous class may hold braces of their own.
        $name = $tokens->next($index);
        $arguments = null !== $name && '(' === $tokens->all[$name]->text ? $tokens->blockEnd($name) : null;
        $open = $tokens->nextOf($arguments ?? $index, '{');
        if (null === $open) {
            return null;
        }

        $end = $tokens->blockEnd($open);
        // An anonymous class has no name, and does not change what `self` refers to here.
        if (null !== $end && null !== $name && $tokens->is($name, T_STRING) && !$tokens->is($index, T_TRAIT)) {
            $this->classes[] = [$index, $end, $tokens->all[$name]->text];
        }

        return $end;
    }

    private function addImport(Tokens $tokens, int $index): void
    {
        $prefix = '';
        $name = '';
        $alias = null;
        $afterAs = false;
        $listed = false;
        $statementImportsClasses = !$tokens->is($tokens->next($index), T_FUNCTION, T_CONST);
        $importsClass = $statementImportsClasses;

        // Unlike PHP-CS-Fixer, which ignores group and comma-separated imports, the classes in them resolve too.
        for ($i = $tokens->next($index); null !== $i; $i = $tokens->next($i)) {
            $token = $tokens->all[$i];
            $ends = ';' === $token->text || T_CLOSE_TAG === $token->id;
            if ($ends || ',' === $token->text || '}' === $token->text) {
                $listed = $listed || ',' === $token->text;
                if ($importsClass || !$listed) {
                    $this->import($prefix.$name, $alias, $importsClass);
                }

                if ($ends) {
                    return;
                }

                $name = '';
                $alias = null;
                $afterAs = false;
                $importsClass = $statementImportsClasses;
            } elseif ('{' === $token->text) {
                $listed = true;
                $prefix = $name;
                $name = '';
            } elseif ($token->is(T_AS)) {
                $afterAs = true;
            } elseif ($afterAs) {
                $alias = $token->text;
                $afterAs = false;
            } elseif ($token->is([T_FUNCTION, T_CONST])) {
                $importsClass = false;
            } else {
                $name .= $token->text;
            }
        }
    }

    private function import(string $name, ?string $alias, bool $isClass): void
    {
        if ('' === $name || str_ends_with($name, '\\')) {
            return;
        }

        $parts = explode('\\', $name);
        $alias = strtolower($alias ?? end($parts));
        $this->imports[$alias] = strtolower($name);
        if ($isClass) {
            $this->classAliases[$alias] = true;
        }
    }
}
