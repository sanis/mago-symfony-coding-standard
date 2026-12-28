<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `psr_autoloading`: names the one class, interface, trait or enum
 * of a file after the file, keeping a `Directory_` prefix it already has. Only
 * the declaration is renamed.
 *
 * Ported from `PsrAutoloadingFixer` (MIT, see THIRD_PARTY_NOTICES.md), without
 * its `dir` option, which Symfony leaves unset.
 */
final class PsrAutoloadingRule extends AbstractCodeRule
{
    /** Names PHP reserves although they are not keywords. */
    private const RESERVED = ['bool', 'false', 'float', 'int', 'iterable', 'mixed', 'never', 'null', 'object', 'parent', 'self', 'string', 'true', 'void'];

    protected function fixerName(): string
    {
        return 'psr_autoloading';
    }

    protected function name(): string
    {
        return 'PSR autoloading';
    }

    protected function message(): string
    {
        return 'Name the class after its file.';
    }

    protected function isRisky(): bool
    {
        return true;
    }

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        $path = '/'.ltrim(str_replace('\\', '/', $context->file->path), '/');
        if (!str_ends_with($path, '.php') || 1 === preg_match('{/(stub|fixture)s?/}i', $path)) {
            return;
        }

        $file = substr($path, (int) strrpos($path, '/') + 1, -strlen('.php'));
        if (!$this->canName($file)) {
            return;
        }

        $namespaces = 0;
        $declaration = null;
        foreach ($tokens->all as $index => $token) {
            if ($token->is(T_NAMESPACE)) {
                ++$namespaces;
            } elseif ($token->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM]) && !$tokens->is($tokens->previous($index), T_DOUBLE_COLON)) {
                // An anonymous class has no name behind its keyword.
                $name = $tokens->next($index);
                if (null === $name || !$tokens->is($name, T_STRING)) {
                    continue;
                }

                if (null !== $declaration) {
                    return;
                }

                $declaration = $name;
            }
        }

        if ($namespaces > 1 || null === $declaration) {
            return;
        }

        $declarations = CurrentFile::declarations($tokens);
        $current = $tokens->all[$declaration]->text;
        $namespace = $declarations->namespaceAt($declaration);
        $expected = $this->expectedName($file, dirname($path), $namespace, $current);

        // Unlike upstream: the name is already taken.
        $taken =
            $declarations->importsClass($expected)
            || null === $namespace && $this->isBuiltIn($expected)
            || $this->dependsOn($tokens, $declaration, $namespace, $expected);
        if ($expected !== $current && !$taken) {
            yield [$declaration, [[$declaration, $declaration, $expected]]];
        }
    }

    private function isBuiltIn(string $name): bool
    {
        return (class_exists($name, false) || interface_exists($name, false)) && (new \ReflectionClass($name))->isInternal();
    }

    /** Whether the declaration extends, implements or uses something of this name. */
    private function dependsOn(Tokens $tokens, int $declaration, ?string $namespace, string $name): bool
    {
        $open = $tokens->nextOf($declaration, '{');
        $end = null === $open ? null : $tokens->blockEnd($open);
        $spellings = array_map('strtolower', [$name, '\\'.(null === $namespace ? '' : $namespace.'\\').$name, 'namespace\\'.$name]);

        $listing = true;
        for ($i = $declaration + 1; $i < (int) $end; ++$i) {
            $token = $tokens->all[$i];
            if ($token->is(T_USE) && !$tokens->is($tokens->next($i), '(')) {
                $listing = true;
            } elseif ('{' === $token->text || ';' === $token->text) {
                $listing = false;
            } elseif ($listing && in_array(strtolower($token->text), $spellings, true)) {
                return true;
            }
        }

        return false;
    }

    /** Whether a class can be called so. */
    private function canName(string $name): bool
    {
        if (1 !== preg_match('/^[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*$/', $name) || in_array(strtolower($name), self::RESERVED, true)) {
            return false;
        }

        try {
            return \PhpToken::tokenize("<?php class $name {}", \TOKEN_PARSE)[3]->is(T_STRING);
        } catch (\CompileError) {
            return false;
        }
    }

    /**
     * The file's name, behind the directories below the namespace that the
     * current name already starts with.
     */
    private function expectedName(string $file, string $directory, ?string $namespace, string $current): string
    {
        $parts = array_values(array_filter(explode('/', $directory)));
        foreach (array_reverse(explode('\\', $namespace ?? '')) as $part) {
            if ([] === $parts || 0 !== strcasecmp($part, $parts[array_key_last($parts)])) {
                break;
            }

            array_pop($parts);
        }

        $name = $file;
        foreach (array_reverse($parts) as $part) {
            $candidate = $part.'_'.$name;
            if (0 !== strcasecmp($candidate, substr($current, -strlen($candidate)))) {
                break;
            }

            $name = $candidate;
        }

        return $name;
    }
}
