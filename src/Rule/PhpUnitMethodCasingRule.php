<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\Line;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\PhpUnit\TestClasses;
use Sanis\MagoSymfony\PhpUnit\TestMethods;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Declarations;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `php_unit_method_casing`: `test_my_code()` becomes
 * `testMyCode()`, and `@depends` follows. A magic method stays as it is, as does
 * one whose new name is taken or is no name, or that the class refers to (see
 * {@see TestMethods::referenced()}). A name that `php_unit_test_annotation` is to
 * write counts as taken, since both rules may fix a file in one pass.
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
        $declarations = CurrentFile::declarations($tokens);
        $fixes = [];
        foreach (TestClasses::of($tokens) as $class) {
            $tests = $this->plan($tokens, $declarations, $class);
            $own = TestMethods::ownNames($tokens, $class);
            $fixes += iterator_to_array(TestMethods::fixes(
                $tokens,
                $class,
                $tests,
                static fn (string $docBlock, bool $isOwn, \Closure $declared): string => self::updateDepends($docBlock, $declared, $own, $isOwn),
            ));
        }

        // In source order: Mago gives a pragma above a docblock to the first issue reported after it.
        ksort($fixes);

        return $fixes;
    }

    /** @return array<int, string|null> by name token, the new name of each test method, or null if it keeps its name */
    private function plan(Tokens $tokens, Declarations $declarations, ClassLike $class): array
    {
        $names = TestMethods::names($tokens, $class);
        $referenced = TestMethods::referenced($tokens, $class);
        foreach (TestMethods::of($class) as $method) {
            $name = (string) $method->name;
            if (!str_starts_with($name, 'test') && TestMethods::isTagged($tokens, TestClasses::docBlock($tokens, $method->keyword))) {
                // Also in camel case, which this rule writes a pass later.
                $prefixed = TestMethods::prefixed($name);
                $names[strtolower($prefixed)] = true;
                $names[strtolower(TestMethods::camelCase($prefixed))] = true;
            }
        }

        $tests = [];
        foreach (TestMethods::of($class) as $method) {
            $name = (string) $method->name;
            $docBlock = TestClasses::docBlock($tokens, $method->keyword);
            if (!$this->isTest($tokens, $declarations, $method, $docBlock)) {
                continue;
            }

            $new = TestMethods::camelCase($name);
            $lower = strtolower($new);
            if (
                $new !== $name
                && (
                    strtolower($name) !== $lower
                    && (
                        isset($names[$lower])
                        || isset($referenced[strtolower($name)])
                    )
                    || ($referenced[strtolower($name)] ?? false)
                    || !TestMethods::canRename($name, $new)
                )
            ) {
                $new = $name;
            } else {
                $names[$lower] = true;
            }

            $tests[(int) $method->nameIndex] = $new === $name ? null : $new;
        }

        return $tests;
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

    /**
     * @param \Closure(string): ?string $declared see {@see TestMethods::fixes()}
     * @param array<string, true>       $own
     * @param bool                      $follows  whether a `@depends` naming a method the class does not
     *                                            declare is put in camel case
     */
    private static function updateDepends(string $docBlock, \Closure $declared, array $own, bool $follows): string
    {
        $update = static function (array $matches) use ($declared, $own, $follows): string {
            // `Other::method` names no method of this class.
            preg_match('/^(?:([a-zA-Z0-9_\\\\\x80-\xff]+)::)?([a-zA-Z0-9_\x80-\xff]*)/', $matches[2], $named);
            [$qualifier, $name] = [$named[1] ?? '', $named[2] ?? ''];
            $new = '' === $qualifier || isset($own[strtolower($qualifier)]) ? $declared($name) : null;
            if (null === $new ? !$follows : $new === $name) {
                return $matches[0];
            }

            return $matches[1].TestMethods::camelCase($matches[2]).$matches[3];
        };

        return implode('', array_map(
            static fn (Line $line): string => str_contains($line->content, '@depends')
                ? Preg::replaceCallback('/(@depends\h+(?:!?(?:clone|shallowClone)\h+)?)(.+)(\b)/', $update, $line->content)
                : $line->content,
            (new DocBlock($docBlock))->getLines(),
        ));
    }
}
