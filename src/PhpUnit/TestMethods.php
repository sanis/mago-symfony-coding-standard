<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpUnit;

use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * What the rules that rename test methods need to know about a test class.
 *
 * The new names are those of `PhpUnitTestAnnotationFixer` and
 * `PhpUnitMethodCasingFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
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
     * The fixes of one class, one for each method: its rename, what the rule
     * changes in its own docblock, and the `@depends` tags that name it. Mago
     * applies the edits of an issue all or none, so a rename is never parted
     * from its tags, and a pragma on a method holds both.
     *
     * @param array<int, string|null>                                                $tests  by name token, the new name of each
     *                                                                                       method whose docblock the rule reads,
     *                                                                                       or null if it keeps its name
     * @param \Closure(string, bool, \Closure(string): ?string, ClassMember): string $update rewrites the docblock of a method.
     *                                                                                       It is told whether the fix is that
     *                                                                                       method's own, and asks the closure what
     *                                                                                       a `@depends` is to say for a name: null
     *                                                                                       if the class declares no such method.
     *
     * @return iterable<int, Rewrite> by name token
     */
    public static function fixes(Tokens $tokens, ClassLike $class, array $tests, \Closure $update): iterable
    {
        foreach ($tests as $index => $new) {
            $declared = static function (string $name) use ($class, $index, $new): ?string {
                $target = $class->method($name);
                if (null === $target) {
                    return null;
                }

                return $index === (int) $target->nameIndex ? $new ?? $name : $name;
            };

            $rewrite = new Rewrite($tokens);
            if (null !== $new) {
                $rewrite->replace($index, $new);
            }

            foreach (self::of($class) as $method) {
                $isOwn = $index === (int) $method->nameIndex;
                $docBlock = TestClasses::docBlock($tokens, $method->keyword);
                if (null === $docBlock && !$isOwn) {
                    // The upstream lookup stops at static. A consumer can still depend on the renamed method.
                    $static = $method->modifier('static');
                    if (null !== $static) {
                        $docBlock = TestClasses::docBlock($tokens, $static->first);
                    }
                }

                // Elsewhere, only a renamed method has tags to follow it.
                if (null === $docBlock || !$isOwn && (null === $new || false === stripos($tokens->all[$docBlock]->text, '@depends'))) {
                    continue;
                }

                $text = $tokens->all[$docBlock]->text;
                $updated = $update($text, $isOwn, $declared, $method);
                if ($updated !== $text) {
                    $rewrite->replace($docBlock, $updated);
                }
            }

            if ([] !== $rewrite->edits()) {
                yield $index => $rewrite;
            }
        }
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
     * The names the class refers to its own methods by, lowercased, which a
     * rename would leave behind: called on `$this`, `self`, `static`, `parent`
     * or the class by name, written in a string in an attribute as in
     * `#[Depends('test_it')]`, in a `@dataProvider` tag that names no other
     * class, or in a callable on the class itself such as `[$this, 'test_it']`
     * or `'self::test_it'`.
     *
     * @return array<string, bool> whether an attribute string or a `@dataProvider` tag names it, which holds
     *                             back even a change of letter case
     */
    public static function referenced(Tokens $tokens, ClassLike $class): array
    {
        $own = self::ownNames($tokens, $class);
        $names = [];
        $attributeEnd = 0;
        for ($i = $class->open + 1; $i < $class->close; ++$i) {
            $token = $tokens->all[$i];
            if ($token->is(T_ATTRIBUTE)) {
                $attributeEnd = $tokens->blockEnd($i) ?? $i;
            } elseif ($token->is(T_CONSTANT_ENCAPSED_STRING)) {
                $parts = explode('::', strtolower(str_replace('\\\\', '\\', substr($token->text, 1, -1))));
                if (
                    $i < $attributeEnd
                    || (2 === count($parts) ? isset($own[$parts[0]]) : self::isInOwnCallable($tokens, $i, $own))
                ) {
                    $name = $parts[count($parts) - 1];
                    $names[$name] = ($names[$name] ?? false) || $i < $attributeEnd;
                }
            } elseif ($token->is(T_DOC_COMMENT)) {
                preg_match_all('/(?<=[\s*])@dataProvider[ \t]+(?:([a-zA-Z0-9_\\\\\x80-\xff]+)::)?([a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*)(?![a-zA-Z0-9_\\\\:\x80-\xff])/', $token->text, $providers, PREG_SET_ORDER);
                foreach ($providers as [, $qualifier, $provider]) {
                    if ('' === $qualifier || isset($own[strtolower($qualifier)])) {
                        $names[strtolower($provider)] = true;
                    }
                }
            } elseif ($token->is(T_STRING) && self::isCalledOnOwn($tokens, $i, $own)) {
                $names[strtolower($token->text)] ??= false;
            }
        }

        return $names;
    }

    /**
     * The ways a class writes its own name, lowercased.
     *
     * @return array<string, true>
     */
    public static function ownNames(Tokens $tokens, ClassLike $class): array
    {
        $names = ['self' => true, 'static' => true];
        if (null !== $class->name) {
            $namespace = CurrentFile::declarations($tokens)->namespaceAt($class->keyword);
            $full = strtolower((null === $namespace ? '' : $namespace.'\\').$class->name);
            $names[strtolower($class->name)] = true;
            $names[$full] = true;
            $names['\\'.$full] = true;
        }

        return $names;
    }

    /** Whether the docblock has a whole `@test` tag, not `@testWith` or `@testdox`. */
    public static function isTagged(Tokens $tokens, ?int $docBlock): bool
    {
        return null !== $docBlock && 1 === preg_match('/(?<=[\s*])@test(?![\w-])/', $tokens->all[$docBlock]->text);
    }

    /** The name `php_unit_test_annotation` gives a method. */
    public static function prefixed(string $name): string
    {
        return 'test'.ucfirst($name);
    }

    /** The name `php_unit_method_casing` gives a method, or a `Class::method`. */
    public static function camelCase(string $name): string
    {
        $parts = explode('::', $name);
        $last = array_pop($parts);
        $parts[] = lcfirst(str_replace('_', '', ucwords($last, '_')));

        return implode('::', $parts);
    }

    /** @param \Closure(string, string): string $rename */
    public static function updateDepends(string $docBlock, \Closure $rename): string
    {
        return (
            preg_replace_callback(
                '~(*ANYCRLF)^\h*(?:(?:/\*\*|\*)\h*)?(?:@test\h+)?@depends\h+(?:!?(?:clone|shallowClone)\h+)?(?:([a-zA-Z0-9_\\\\\x80-\xff]+)::)?\K[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*(?=\s|\*/|$)~mi',
                static fn (array $matches): string => $rename($matches[1] ?? '', $matches[0]),
                $docBlock,
            ) ?? $docBlock
        );
    }

    /** Whether a method may be renamed so: neither name is one PHP keeps for itself (`__…`), and the new one is valid. */
    public static function canRename(string $from, string $to): bool
    {
        return !str_starts_with($from, '__') && !str_starts_with($to, '__') && 1 === preg_match('/^[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*$/', $to);
    }

    /**
     * @param array<string, true> $own
     */
    private static function isCalledOnOwn(Tokens $tokens, int $index, array $own): bool
    {
        $object = TestClasses::calledOn($tokens, $index);
        if (null === $object) {
            return false;
        }

        $written = strtolower($tokens->all[$object]->text);

        return '$this' === $written || $tokens->is($tokens->next($object), T_DOUBLE_COLON) && ('parent' === $written || isset($own[$written]));
    }

    /**
     * Whether the string at `$index` is the method of a `[$this, 'name']` or
     * `array(self::class, 'name')` callable.
     *
     * @param array<string, true> $own
     */
    private static function isInOwnCallable(Tokens $tokens, int $index, array $own): bool
    {
        $comma = $tokens->previous($index);
        $close = $tokens->next($index);
        if ($tokens->is($close, ord(','))) {
            $close = $tokens->next((int) $close);
        }

        if (!$tokens->is($comma, ord(',')) || null === $close) {
            return false;
        }

        $object = $tokens->previous((int) $comma);
        if (null === $object) {
            return false;
        }

        $written = strtolower($tokens->all[$object]->text);
        if ('class' === $written) {
            $colon = $tokens->previous($object);
            $object = $tokens->is($colon, T_DOUBLE_COLON) ? $tokens->previous((int) $colon) : null;
            if (null === $object || !isset($own[strtolower($tokens->all[$object]->text)])) {
                return false;
            }
        } elseif ('$this' !== $written) {
            return false;
        }

        $open = $tokens->previous($object);

        return match ($tokens->all[$close]->text) {
            ']' => $tokens->is($open, ord('[')),
            ')' => $tokens->is($open, ord('(')) && $tokens->is($tokens->previous((int) $open), T_ARRAY),
            default => false,
        };
    }
}
