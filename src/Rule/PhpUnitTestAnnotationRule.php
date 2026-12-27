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
 * calls it or names it in a string. `@depends` then keeps naming it.
 *
 * Ported from `PhpUnitTestAnnotationFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpUnitTestAnnotationRule extends AbstractTokenRule
{
    /** A whole `@test` tag, not `@testWith` or `@testdox`. */
    private const TAG = '/@test(?![\w-])/';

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
        $seen = [];
        foreach (array_reverse(TestClasses::of($tokens)) as $class) {
            [$tests, $kept] = $this->plan($tokens, $class);
            foreach ($tests as [$index, $docBlock, $new]) {
                if (isset($seen[$index])) {
                    continue;
                }

                $seen[$index] = true;
                $rewrite = new Rewrite($tokens);
                if (null !== $new) {
                    $rewrite->replace($index, $new);
                }

                $text = $tokens->all[$docBlock]->text;
                $updated = self::updateDocBlock($text, $kept);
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
     *                                                                        new name of each method to
     *                                                                        change, and the methods that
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
            if (null === $docBlock || !$prefixed && 1 !== preg_match(self::TAG, $tokens->all[$docBlock]->text)) {
                if (!$prefixed) {
                    $kept[strtolower($name)] = true;
                }

                continue;
            }

            $new = null;
            if (!$prefixed) {
                $new = 'test'.ucfirst($name);
                if (isset($names[strtolower($new)]) || isset($referenced[strtolower($name)]) || !TestMethods::canRename($name, $new)) {
                    $kept[strtolower($name)] = true;

                    continue;
                }

                $names[strtolower($new)] = true;
            }

            $tests[] = [(int) $method->nameIndex, $docBlock, $new];
        }

        return [$tests, $kept];
    }

    /** @param array<string, true> $kept */
    private static function updateDocBlock(string $docBlock, array $kept): string
    {
        return implode('', array_map(
            static function (Line $line) use ($kept): string {
                $content = $line->content;
                if (!str_contains($content, '@testWith') && !str_contains($content, '@testdox')) {
                    $content = (string) preg_replace('/ @test(?![\w-])/', '', $content);
                }

                // Only a plain method name, maybe cloned, is one of this class for certain.
                return (string) preg_replace_callback(
                    '/(@depends +(?:(?:!?clone|!?shallowClone) +)?)([a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*)(?=\s|\*\/|$)/i',
                    static function (array $matches) use ($kept): string {
                        [, $tag, $name] = $matches;
                        if (str_starts_with($name, 'test') || isset($kept[strtolower($name)])) {
                            return $tag.$name;
                        }

                        return $tag.'test'.ucfirst($name);
                    },
                    $content,
                );
            },
            (new DocBlock($docBlock))->getLines(),
        ));
    }
}
