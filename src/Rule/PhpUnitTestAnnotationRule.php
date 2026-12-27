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
use Sanis\MagoSymfony\Syntax\Rewrite;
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
        foreach (array_reverse(TestClasses::of($tokens)) as $class) {
            [$tests, $kept] = $this->plan($tokens, $class);
            $own = TestMethods::ownNames($tokens, $class);
            foreach ($tests as [$index, $docBlock, $new]) {
                $rewrite = new Rewrite($tokens);
                if (null !== $new) {
                    $rewrite->replace($index, $new);
                }

                $text = $tokens->all[$docBlock]->text;
                $updated = self::updateDocBlock($text, $class, $kept, $own, isset($kept[strtolower($tokens->all[$index]->text)]));
                if ($updated !== $text) {
                    $rewrite->replace($docBlock, $updated);
                }

                if ([] !== $rewrite->edits()) {
                    yield $index => $rewrite;
                }
            }
        }
    }

    /**
     * @return array{list<array{int, int, string|null}>, array<string, true>} the name, docblock and
     *                                                                        new name of each test
     *                                                                        method, and the methods that
     *                                                                        keep a name without `test`
     */
    private function plan(Tokens $tokens, ClassLike $class): array
    {
        $names = TestMethods::names($tokens, $class);
        $referenced = TestMethods::referenced($tokens, $class);
        $tests = [];
        $kept = [];
        foreach (TestMethods::of($class) as $method) {
            $name = (string) $method->name;
            $prefixed = str_starts_with($name, 'test');
            $docBlock = TestClasses::docBlock($tokens, $method->keyword);
            $tagged = TestMethods::isTagged($tokens, $docBlock);

            $new = null;
            if (!$prefixed) {
                $new = TestMethods::prefixed($name);
                if (!$tagged || isset($names[strtolower($new)]) || isset($referenced[strtolower($name)]) || !TestMethods::canRename($name, $new)) {
                    $kept[strtolower($name)] = true;
                    $new = null;
                } else {
                    $names[strtolower($new)] = true;
                }
            }

            if (null !== $docBlock && ($prefixed || $tagged)) {
                $tests[] = [(int) $method->nameIndex, $docBlock, $new];
            }
        }

        return [$tests, $kept];
    }

    /**
     * @param array<string, true> $kept
     * @param array<string, true> $own
     * @param bool                $keepsTag whether the method keeps its name, so `@test` must stay
     */
    private static function updateDocBlock(string $docBlock, ClassLike $class, array $kept, array $own, bool $keepsTag): string
    {
        $cased = [];
        foreach (TestMethods::of($class) as $method) {
            $cased[strtolower(TestMethods::camelCase((string) $method->name))] = true;
        }

        return implode('', array_map(
            static function (Line $line) use ($class, $cased, $kept, $own, $keepsTag): string {
                $content = $line->content;
                if (!$keepsTag && !str_contains($content, '@testWith') && !str_contains($content, '@testdox')) {
                    $content = (string) preg_replace('/ @test(?![\w-])/', '', $content);
                }

                // Only a method name, maybe cloned or after the class's own name, is one of this class for certain.
                return (string) preg_replace_callback(
                    '/(@depends[ \t]+(?:(?:!?clone|!?shallowClone) +)?(?:([a-zA-Z0-9_\\\\\x80-\xff]+)::)?)([a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*)(?=\s|\*\/|$)/i',
                    static function (array $matches) use ($class, $cased, $kept, $own): string {
                        [$match, $tag, $qualifier, $name] = $matches;
                        if (
                            '' !== $qualifier
                            && !isset($own[strtolower($qualifier)])
                            || str_starts_with($name, 'test')
                            || isset($kept[strtolower($name)])
                            || null === $class->method($name)
                            && isset($cased[strtolower(TestMethods::camelCase($name))])
                        ) {
                            return $match;
                        }

                        return $tag.TestMethods::prefixed($name);
                    },
                    $content,
                );
            },
            (new DocBlock($docBlock))->getLines(),
        ));
    }
}
