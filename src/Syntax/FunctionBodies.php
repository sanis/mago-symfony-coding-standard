<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;

/** What the rules about closures ask of the tokens of a function. */
final class FunctionBodies
{
    public const SUPERGLOBALS = ['$_COOKIE', '$_ENV', '$_FILES', '$_GET', '$_POST', '$_REQUEST', '$_SERVER', '$_SESSION', '$GLOBALS'];

    /** What reaches variables by a name that is not written there. */
    private const INDIRECT = [T_EVAL, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE];

    private function __construct()
    {
    }

    /** Whether the token reaches a variable or code PHP only finds when it runs. */
    public static function isIndirect(Tokens $tokens, int $index): bool
    {
        if ($tokens->is($index, ...self::INDIRECT)) {
            return true;
        }

        // `$$a` and `${...}`.
        return $tokens->is($index, ord('$')) && $tokens->is($tokens->next($index), T_VARIABLE, ord('{'));
    }

    /** The kinds of the classes and their like. */
    public const CLASS_LIKE = [NodeKind::Class_, NodeKind::Interface, NodeKind::Trait, NodeKind::Enum, NodeKind::AnonymousClass];

    /** @return array<int, int> the `}` of the body of each class and its like, by its `{` */
    public static function classBodies(Tokens $tokens, Nodes $nodes): array
    {
        $bodies = [];
        foreach ($nodes->of(...self::CLASS_LIKE) as $class) {
            $open = self::classBody($tokens, $nodes, $class);
            if (null !== $open) {
                $bodies[$open] = $tokens->blockEnd($open) ?? $open;
            }
        }

        return $bodies;
    }

    /** The first `{` outside brackets, which opens the body of a class or its like. */
    public static function classBody(Tokens $tokens, Nodes $nodes, Node $class): ?int
    {
        $first = $nodes->first($class);
        $last = $nodes->last($class);
        if (null === $first || null === $last || !in_array($class->kind, self::CLASS_LIKE, true)) {
            return null;
        }

        foreach ($nodes->outsideBrackets($first, $last) as $index) {
            if ($tokens->is($index, ord('{'))) {
                return $index;
            }
        }

        return null;
    }
}
