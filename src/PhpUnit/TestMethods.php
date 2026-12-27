<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpUnit;

use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Tokens;

/** What the rules that rename test methods need to know about a test class. */
final class TestMethods
{
    private function __construct()
    {
    }

    /**
     * The methods of the class itself, from the last to the first, as upstream
     * renames them. Unlike upstream, not those of an anonymous class or a
     * function declared inside one, which no test runner calls.
     *
     * @return list<ClassMember>
     */
    public static function of(ClassLike $class): array
    {
        return array_reverse(array_values(array_filter(
            $class->members,
            static fn (ClassMember $member): bool => ClassMember::METHOD === $member->kind,
        )));
    }

    /**
     * The names taken in a class, lowercased: by its methods, and by any
     * function written inside it, as upstream counts them.
     *
     * @return array<string, true>
     */
    public static function names(Tokens $tokens, ClassLike $class): array
    {
        $names = [];
        for ($i = $class->open + 1; $i < $class->close; ++$i) {
            if (!$tokens->is($i, T_FUNCTION)) {
                continue;
            }

            $name = $tokens->next($i);
            if (null !== $name && '&' === $tokens->all[$name]->text) {
                $name = $tokens->next($name);
            }

            if (null !== $name && '(' !== $tokens->all[$name]->text) {
                $names[strtolower($tokens->all[$name]->text)] = true;
            }
        }

        return $names;
    }

    /**
     * The names the class uses to reach a method other than by declaring it,
     * lowercased: called on an object or a class, or written in a string as in
     * `#[Depends('test_it')]`. Renaming such a method would leave them behind.
     *
     * @return array<string, true>
     */
    public static function referenced(Tokens $tokens, ClassLike $class): array
    {
        $names = [];
        for ($i = $class->open + 1; $i < $class->close; ++$i) {
            $token = $tokens->all[$i];
            if ($token->is(T_CONSTANT_ENCAPSED_STRING)) {
                $parts = explode('::', substr($token->text, 1, -1));
                $names[strtolower($parts[count($parts) - 1])] = true;
            } elseif ($token->is(T_STRING) && $tokens->is($tokens->previous($i), T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON)) {
                $next = $tokens->next($i);
                if (null !== $next && '(' === $tokens->all[$next]->text) {
                    $names[strtolower($token->text)] = true;
                }
            }
        }

        return $names;
    }

    /** Whether PHP keeps the name for itself: renaming a magic method breaks the class. */
    public static function canRename(string $from, string $to): bool
    {
        return !str_starts_with($from, '__') && !str_starts_with($to, '__') && 1 === preg_match('/^[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*$/', $to);
    }
}
