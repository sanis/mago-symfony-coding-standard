<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpUnit;

use Mago\Sdk\Span;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * Which classes of a file are surely PHPUnit test cases, for rules that must not
 * guess: stricter than {@see TestClasses}, which takes a test name anywhere in
 * the header.
 */
final class TestCaseClasses
{
    private function __construct()
    {
    }

    /**
     * The resolved name of the parent, if it is one only a test case has: ending
     * in `TestCase` or `Test`.
     */
    public static function parent(SourceFile $file, Tokens $tokens, ClassLike $class): ?string
    {
        if (T_CLASS !== $class->kind || null === $class->extends) {
            return null;
        }

        $name = $tokens->all[$class->extends];
        $resolved = $file->getResolvedName(new Span($name->pos, $name->pos + strlen($name->text)))->name ?? $name->text;
        $resolved = ltrim($resolved, '\\');

        return 1 === preg_match('/(?:TestCase|Test)$/', $resolved) ? $resolved : null;
    }
}
