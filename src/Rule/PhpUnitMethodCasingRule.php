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
use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Declarations;
use Sanis\MagoSymfony\Syntax\Rewrite;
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
        $declarations = new Declarations($tokens);
        $seen = [];
        foreach (array_reverse(TestClasses::of($tokens)) as $class) {
            [$tests, $kept] = $this->plan($tokens, $declarations, $class);
            $own = TestMethods::ownNames($tokens, $class);
            foreach ($tests as [$index, $docBlock, $new]) {
                if (isset($seen[$index])) {
                    continue;
                }

                $seen[$index] = true;
                $rewrite = new Rewrite($tokens);
                if (null !== $new) {
                    $rewrite->replace($index, $new);
                }

                if (null !== $docBlock) {
                    $text = $tokens->all[$docBlock]->text;
                    $updated = self::updateDepends($text, $kept, $own);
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

    /**
     * @return array{list<array{int, int|null, string|null}>, array<string, true>} the name, docblock and
     *                                                                             new name of each test
     *                                                                             method, and the methods
     *                                                                             that keep their name
     */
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
                $names[strtolower(self::camelCase($prefixed))] = true;
            }
        }

        $tests = [];
        $kept = [];
        foreach (TestMethods::of($class) as $method) {
            $name = (string) $method->name;
            $docBlock = TestClasses::docBlock($tokens, $method->keyword);
            if (!$this->isTest($tokens, $declarations, $method, $docBlock)) {
                $kept[strtolower($name)] = true;

                continue;
            }

            $new = self::camelCase($name);
            $lower = strtolower($new);
            if (
                $new !== $name
                && (
                    strtolower($name) !== $lower
                    && (
                        isset($names[$lower])
                        || isset($referenced[strtolower($name)])
                    )
                    || !TestMethods::canRename($name, $new)
                )
            ) {
                $kept[strtolower($name)] = true;
                $new = $name;
            } else {
                $names[$lower] = true;
            }

            $tests[] = [(int) $method->nameIndex, $docBlock, $new === $name ? null : $new];
        }

        return [$tests, $kept];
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

    /**
     * @param array<string, true> $kept
     * @param array<string, true> $own
     */
    private static function updateDepends(string $docBlock, array $kept, array $own): string
    {
        $update = static function (array $matches) use ($kept, $own): string {
            foreach (explode(' ', strtolower($matches[2])) as $word) {
                // `Other::method` names no method of this class.
                $parts = explode('::', $word);
                if (isset($kept[2 === count($parts) && isset($own[$parts[0]]) ? $parts[1] : $word])) {
                    return $matches[0];
                }
            }

            return $matches[1].self::camelCase($matches[2]).$matches[3];
        };

        return implode('', array_map(
            static fn (Line $line): string => str_contains($line->content, '@depends')
                ? Preg::replaceCallback('/(@depends\s+)(.+)(\b)/', $update, $line->content)
                : $line->content,
            (new DocBlock($docBlock))->getLines(),
        ));
    }
}
