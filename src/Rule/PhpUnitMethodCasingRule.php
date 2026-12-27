<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\Line;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\PhpUnit\TestClasses;
use Sanis\MagoSymfony\PhpUnit\TestMethods;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Declarations;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `php_unit_method_casing`: `test_my_code()` becomes
 * `testMyCode()`, and `@depends` follows. A magic method, and a method whose new
 * name is taken or is no name, stay as they are.
 *
 * Ported from `PhpUnitMethodCasingFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpUnitMethodCasingRule extends AbstractTokenRule
{
    private const ATTRIBUTE = 'phpunit\framework\attributes\test';

    protected function fixerName(): string
    {
        return 'php_unit_method_casing';
    }

    protected function name(): string
    {
        return 'PHPUnit test method casing';
    }

    protected function message(): string
    {
        return 'Write the name of a test method in camel case.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $declarations = new Declarations($tokens);
        $seen = [];
        foreach (array_reverse(TestClasses::of($tokens)) as $class) {
            $names = TestMethods::names($tokens, $class);
            foreach (TestMethods::of($class) as $method) {
                $index = (int) $method->nameIndex;
                $name = (string) $method->name;
                $docBlock = TestClasses::docBlock($tokens, $method->keyword);
                if (isset($seen[$index]) || !$this->isTest($tokens, $declarations, $method, $docBlock)) {
                    continue;
                }

                $seen[$index] = true;
                $new = self::camelCase($name);
                $lower = strtolower($new);
                if (strtolower($name) !== $lower && isset($names[$lower])) {
                    continue;
                }

                $rewrite = new Rewrite($tokens);
                if ($new !== $name) {
                    if (!TestMethods::canRename($name, $new)) {
                        continue;
                    }

                    $names[$lower] = true;
                    $rewrite->replace($index, $new);
                }

                if (null !== $docBlock) {
                    $text = $tokens->all[$docBlock]->text;
                    $updated = self::updateDepends($text);
                    if ($updated !== $text) {
                        $rewrite->replace($docBlock, $updated);
                    }
                }

                if ([] !== $rewrite->edits()) {
                    yield $index => $rewrite;
                }
            }
        }
    }

    private function isTest(Tokens $tokens, Declarations $declarations, ClassMember $method, ?int $docBlock): bool
    {
        return (
            str_starts_with((string) $method->name, 'test')
                || null !== $docBlock
                && str_contains($tokens->all[$docBlock]->text, '@test')
                || $this->hasTestAttribute($tokens, $declarations, $method)
        );
    }

    private function hasTestAttribute(Tokens $tokens, Declarations $declarations, ClassMember $method): bool
    {
        for ($i = $method->first; $i < $method->keyword; ++$i) {
            if (!$tokens->is($i, T_ATTRIBUTE)) {
                continue;
            }

            $end = $tokens->blockEnd($i) ?? $method->keyword;
            // Each attribute of the group, past the arguments of the one before.
            for ($j = $tokens->next($i); null !== $j && $j < $end; $j = $tokens->next($j)) {
                if ('(' === $tokens->all[$j]->text) {
                    $j = $tokens->blockEnd($j) ?? $end;
                } elseif (',' !== $tokens->all[$j]->text && self::ATTRIBUTE === self::resolve($tokens->all[$j]->text, $declarations, $j)) {
                    return true;
                }
            }

            $i = $end;
        }

        return false;
    }

    /** The full name of an attribute class, lowercased. */
    private static function resolve(string $name, Declarations $declarations, int $index): string
    {
        $name = strtolower($name);
        if (str_starts_with($name, '\\')) {
            return substr($name, 1);
        }

        $namespace = strtolower((string) $declarations->namespaceAt($index));
        $prefix = '' === $namespace ? '' : $namespace.'\\';
        if (str_starts_with($name, 'namespace\\')) {
            return $prefix.substr($name, strlen('namespace\\'));
        }

        $parts = explode('\\', $name, 2);
        $first = $parts[0];
        $rest = $parts[1] ?? null;
        $import = $declarations->importsClass($first) ? ltrim($declarations->imports()[$first], '\\') : null;
        if (null === $import) {
            return $prefix.$name;
        }

        return null === $rest ? $import : $import.'\\'.$rest;
    }

    private static function camelCase(string $name): string
    {
        $parts = explode('::', $name);
        $last = array_pop($parts);
        $parts[] = lcfirst(str_replace('_', '', ucwords($last, '_')));

        return implode('::', $parts);
    }

    private static function updateDepends(string $docBlock): string
    {
        $lines = (new DocBlock($docBlock))->getLines();

        return implode('', array_map(
            static fn (Line $line): string => str_contains($line->content, '@depends')
                ? Preg::replaceCallback('/(@depends\s+)(.+)(\b)/', static fn (array $matches): string => $matches[1].self::camelCase($matches[2]).$matches[3], $line->content)
                : $line->content,
            $lines,
        ));
    }
}
