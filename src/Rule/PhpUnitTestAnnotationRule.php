<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\Line;
use Sanis\MagoSymfony\PhpUnit\TestClasses;
use Sanis\MagoSymfony\PhpUnit\TestMethods;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `php_unit_test_annotation` in its `prefix` style: a method with
 * `@test` gets the `test` prefix instead, and `@depends` follows.
 *
 * A method stays as it is when it is magic, its new name is taken, or the class
 * refers to it (see {@see TestMethods::referenced()}). It keeps `@test`, and
 * `@depends` keeps naming it, but its own `@depends` follows the other methods.
 *
 * Ported from `PhpUnitTestAnnotationFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpUnitTestAnnotationRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'php_unit_test_annotation';
    }

    protected function name(): string
    {
        return 'PHPUnit test prefix';
    }

    protected function message(): string
    {
        return 'Start the name of a test method with `test` instead of using `@test`.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $fixes = [];
        foreach (TestClasses::of($tokens) as $class) {
            $tests = $this->plan($tokens, $class);
            $own = TestMethods::ownNames($tokens, $class);
            $fixes += iterator_to_array(TestMethods::fixes($tokens, $class, $tests, static function (string $docBlock, bool $isOwn, \Closure $declared, ClassMember $method) use ($tests, $own): string {
                // A method that is not prefixed and keeps its name stays a test only by `@test`.
                $stripsTag = $isOwn && (null !== $tests[(int) $method->nameIndex] || str_starts_with((string) $method->name, 'test'));

                return self::updateDocBlock($docBlock, $declared, $own, $isOwn, $stripsTag);
            }));
        }

        // In source order: Mago gives a pragma above a docblock to the first issue reported after it.
        ksort($fixes);

        return $fixes;
    }

    /**
     * @return array<int, string|null> by name token, the new name of each method with `@test` or the
     *                                 prefix, or null if it keeps its name
     */
    private function plan(Tokens $tokens, ClassLike $class): array
    {
        $names = TestMethods::names($tokens, $class);
        $referenced = TestMethods::referenced($tokens, $class);
        $tests = [];
        foreach (TestMethods::of($class) as $method) {
            $name = (string) $method->name;
            $prefixed = str_starts_with($name, 'test');
            $docBlock = TestClasses::docBlock($tokens, $method->keyword);
            $tagged = TestMethods::isTagged($tokens, $docBlock);
            if (null === $docBlock || !$prefixed && !$tagged) {
                continue;
            }

            $new = null;
            if (!$prefixed) {
                $new = TestMethods::prefixed($name);
                if (isset($names[strtolower($new)]) || isset($referenced[strtolower($name)]) || !TestMethods::canRename($name, $new)) {
                    $new = null;
                } else {
                    $names[strtolower($new)] = true;
                }
            }

            $tests[(int) $method->nameIndex] = $new;
        }

        return $tests;
    }

    /**
     * @param \Closure(string): ?string $declared see {@see TestMethods::fixes()}
     * @param array<string, true>       $own
     * @param bool                      $follows  whether a `@depends` naming a method the class does not
     *                                            declare gets the prefix
     */
    private static function updateDocBlock(string $docBlock, \Closure $declared, array $own, bool $follows, bool $stripsTag): string
    {
        return implode('', array_map(
            static function (Line $line) use ($declared, $own, $follows, $stripsTag): string {
                $content = $line->content;
                if ($stripsTag && !str_contains($content, '@testWith') && !str_contains($content, '@testdox')) {
                    $content = (string) preg_replace('/ @test(?![\w-])/', '', $content);
                }

                // Only a method name, maybe cloned or after the class's own name, is one of this class for certain.
                return (string) preg_replace_callback(
                    '/(@depends[ \t]+(?:(?:!?clone|!?shallowClone) +)?(?:([a-zA-Z0-9_\\\\\x80-\xff]+)::)?)([a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*)(?=\s|\*\/|$)/i',
                    static function (array $matches) use ($declared, $own, $follows): string {
                        [$match, $tag, $qualifier, $name] = $matches;
                        if ('' !== $qualifier && !isset($own[strtolower($qualifier)])) {
                            return $match;
                        }

                        return $tag.($declared($name) ?? ($follows && !str_starts_with($name, 'test') ? TestMethods::prefixed($name) : $name));
                    },
                    $content,
                );
            },
            (new DocBlock($docBlock))->getLines(),
        ));
    }
}
