<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpUnit;

use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\ClassElements;
use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * The PHPUnit test classes of one file, as PHP-CS-Fixer tells them: a class
 * that extends another, with a name in its header that ends in `Test` or
 * `TestCase`, maybe followed by `Interface`. A class {@see ClassElements} cannot
 * read to its end is left out.
 *
 * Ported from `PhpUnitTestCaseAnalyzer` and `DocBlockAnnotationTrait` (MIT, see
 * THIRD_PARTY_NOTICES.md).
 */
final class TestClasses
{
    private function __construct()
    {
    }

    /** @return list<ClassLike> in the order of their keywords, anonymous classes included */
    public static function of(Tokens $tokens): array
    {
        return array_values(array_filter(
            CurrentFile::classElements($tokens)->all,
            static fn (ClassLike $class): bool => T_CLASS === $class->kind && null !== $class->extends && self::hasTestName($tokens, $class),
        ));
    }

    /** @return iterable<int> every token inside the body of a test class, each once */
    public static function bodyTokens(Tokens $tokens): iterable
    {
        $end = 0;
        foreach (self::of($tokens) as $class) {
            for ($i = max($end, $class->open + 1); $i < $class->close; ++$i) {
                yield $i;
            }

            $end = max($end, $class->close);
        }
    }

    /** @return iterable<int, string> own assertion calls by name token, lowercased */
    public static function assertions(Tokens $tokens): iterable
    {
        $bodies = [];
        foreach (CurrentFile::classElements($tokens)->all as $class) {
            $bodies[$class->open] = $class->close;
        }

        foreach (self::of($tokens) as $class) {
            for ($i = $class->open + 1; $i < $class->close; ++$i) {
                // A nested class has its own $this and self.
                if (isset($bodies[$i])) {
                    $i = $bodies[$i];

                    continue;
                }

                if (!$tokens->is($i, T_STRING)) {
                    continue;
                }

                $name = strtolower($tokens->all[$i]->text);
                if (str_starts_with($name, 'assert') && self::isOwnCall($tokens, $i)) {
                    yield $i => $name;
                }
            }
        }
    }

    /** Whether the name at `$index` is called on `$this`, `self` or `static`. */
    public static function isOwnCall(Tokens $tokens, int $index): bool
    {
        $object = self::calledOn($tokens, $index);

        return null !== $object && in_array(strtolower($tokens->all[$object]->text), ['$this', 'self', 'static'], true);
    }

    /** The token before the `->`, `?->` or `::` of a call, if the name at `$index` is that of one. */
    public static function calledOn(Tokens $tokens, int $index): ?int
    {
        $operator = $tokens->previous($index);
        $next = $tokens->next($index);
        if (!$tokens->is($operator, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON) || null === $next || '(' !== $tokens->all[$next]->text) {
            return null;
        }

        return $tokens->previous((int) $operator);
    }

    /**
     * The docblock of a declaration, past the modifiers, attributes and other
     * comments between them. `static` is not passed, as upstream does not.
     */
    public static function docBlock(Tokens $tokens, int $keyword): ?int
    {
        for ($i = $keyword - 1; $i >= 0; --$i) {
            if ($tokens->is($i, T_WHITESPACE, T_COMMENT, T_PUBLIC, T_PROTECTED, T_PRIVATE, T_FINAL, T_ABSTRACT, T_READONLY)) {
                continue;
            }

            if (']' === $tokens->all[$i]->text) {
                $start = $tokens->blockStart($i);
                if (!$tokens->is($start, T_ATTRIBUTE)) {
                    return null;
                }

                $i = (int) $start;

                continue;
            }

            return $tokens->is($i, T_DOC_COMMENT) ? $i : null;
        }

        return null;
    }

    private static function hasTestName(Tokens $tokens, ClassLike $class): bool
    {
        for ($i = $class->keyword + 1; $i < $class->open; ++$i) {
            // The arguments of an anonymous class name nothing.
            if ('(' === $tokens->all[$i]->text) {
                $i = $tokens->blockEnd($i) ?? $class->open;
            } elseif ($tokens->is($i, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE)) {
                foreach (explode('\\', $tokens->all[$i]->text) as $part) {
                    if (1 === preg_match('/(?:Test|TestCase)(?:Interface)?$/', $part)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
