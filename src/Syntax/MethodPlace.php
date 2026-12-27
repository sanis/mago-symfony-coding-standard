<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/**
 * Where Symfony's coding standard page wants a method: the constructor, and in
 * tests `setUp()` and `tearDown()`, before the others.
 */
enum MethodPlace
{
    case First;
    case ByVisibility;
    /** Neither: the page says nothing that surely holds for it. */
    case Anywhere;

    public static function of(ClassMember $method, ClassLike $class, bool $isTest): self
    {
        $name = strtolower((string) $method->name);
        if ('__construct' === $name) {
            return self::First;
        }

        // PHPUnit's class-wide hooks are often written beside `setUp()`, and the page does not speak of them.
        if ('setupbeforeclass' === $name || 'teardownafterclass' === $name) {
            return self::Anywhere;
        }

        if ('setup' !== $name && 'teardown' !== $name) {
            return self::ByVisibility;
        }

        if ($isTest) {
            return self::First;
        }

        // A trait, or a class with a parent, may be a test without showing it.
        return T_TRAIT === $class->kind || null !== $class->extends ? self::Anywhere : self::ByVisibility;
    }
}
