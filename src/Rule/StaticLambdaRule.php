<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\FunctionBodies;
use Sanis\MagoSymfony\Syntax\Nodes;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `static_lambda`: a closure or arrow function that cannot reach
 * `$this` is declared `static`.
 *
 * Unlike PHP-CS-Fixer, it also leaves one that calls an instance method of its
 * class through `self::`, `static::` or the class's name, and one that is passed
 * to `Closure::bind()` with an object, or by name.
 *
 * Ported from `StaticLambdaFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class StaticLambdaRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'static_lambda';
    }

    protected function name(): string
    {
        return 'Static lambda';
    }

    protected function message(): string
    {
        return 'Declare a closure that does not use `$this` as `static`.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = CurrentFile::nodes($tokens, $file);
        $bodies = null;
        $classes = null;
        foreach ($nodes->of(NodeKind::Closure, NodeKind::ArrowFunction) as $function) {
            $keyword = $this->keyword($tokens, $nodes, $function);
            $static = null !== $keyword && $tokens->is($tokens->previous($keyword), T_STATIC);

            // A closure's body is its block, an arrow function's its expression.
            $children = $nodes->children($function);
            $body = NodeKind::Closure === $function->kind ? $nodes->child($function, NodeKind::Block) : end($children);
            if ($static || null === $keyword || false === $body || null === $body) {
                continue;
            }

            $first = $nodes->first($body);
            $last = $nodes->last($body);
            $bodies ??= FunctionBodies::classBodies($tokens, $nodes);
            $classes ??= $this->classes($nodes);
            if (
                null === $first
                || null === $last
                || $this->mayReachThis($tokens, $bodies, $first, $last)
                || $this->callsInstanceMethod($tokens, $nodes, $function, $classes, $bodies, $first, $last)
                || $this->isBound($tokens, $nodes, $function)
            ) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->prepend($keyword, 'static ');

            yield $keyword => $rewrite;
        }
    }

    /** The `function` or `fn` of a closure, which attributes may stand before. */
    private function keyword(Tokens $tokens, Nodes $nodes, Node $function): ?int
    {
        for ($i = $nodes->first($function), $last = $nodes->last($function); null !== $i && $i <= $last; $i = $tokens->next($i)) {
            if ($tokens->is($i, T_FUNCTION, T_FN)) {
                return $i;
            }

            if ($tokens->is($i, T_ATTRIBUTE)) {
                $i = $tokens->blockEnd($i) ?? $i;
            }
        }

        return null;
    }

    /** @param array<int, int> $bodies */
    private function mayReachThis(Tokens $tokens, array $bodies, int $first, int $last): bool
    {
        foreach ($this->outsideClasses($bodies, $first, $last) as $i) {
            $token = $tokens->all[$i];
            if (
                $token->is(T_VARIABLE)
                && '$this' === strtolower($token->text)
                || $token->is([T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE])
                && in_array('parent', explode('\\', strtolower($token->text)), true)
                && !$this->namesArgument($tokens, $i)
                || FunctionBodies::isIndirect($tokens, $i)
            ) {
                return true;
            }
        }

        return false;
    }

    private function namesArgument(Tokens $tokens, int $index): bool
    {
        return $tokens->is($tokens->next($index), ord(':')) && $tokens->is($tokens->previous($index), ord('('), ord(','));
    }

    /**
     * The tokens of a body, those of the classes written in it aside: their
     * methods have a `$this` and a `self` of their own.
     *
     * @param array<int, int> $bodies
     *
     * @return iterable<int>
     */
    private function outsideClasses(array $bodies, int $first, int $last): iterable
    {
        for ($i = $first; $i <= $last; ++$i) {
            if (isset($bodies[$i])) {
                $i = $bodies[$i];

                continue;
            }

            yield $i;
        }
    }

    /** The class, or its like, that a node stands in. */
    private function classOf(Nodes $nodes, Node $node): ?Node
    {
        foreach ($nodes->file->getAncestors($node) as $ancestor) {
            if (in_array($ancestor->kind, FunctionBodies::CLASS_LIKE, true)) {
                return $ancestor;
            }
        }

        return null;
    }

    /**
     * @return array<int, array{list<string>, array<string, true>}> by the id of each class with
     *                                                              instance methods, the names it
     *                                                              goes by and theirs
     */
    private function classes(Nodes $nodes): array
    {
        $classes = [];
        foreach ($nodes->of(NodeKind::Method) as $method) {
            $class = $this->classOf($nodes, $method);
            $name = $nodes->child($method, NodeKind::LocalIdentifier);
            $static = false;
            foreach ($nodes->children($method) as $child) {
                $static = $static || NodeKind::Modifier === $child->kind && 'static' === strtolower($nodes->text($child));
            }

            if (null === $class || null === $name || $static) {
                continue;
            }

            if (!isset($classes[$class->id])) {
                $own = ['self', 'static'];
                $className = $nodes->child($class, NodeKind::LocalIdentifier);
                if (null !== $className) {
                    $own[] = strtolower($nodes->text($className));
                }

                $classes[$class->id] = [$own, []];
            }

            $classes[$class->id][1][strtolower($nodes->text($name))] = true;
        }

        return $classes;
    }

    /**
     * Whether the body calls, on its own class, a method declared there without `static`.
     *
     * @param array<int, array{list<string>, array<string, true>}> $classes
     * @param array<int, int>                                      $bodies
     */
    private function callsInstanceMethod(Tokens $tokens, Nodes $nodes, Node $function, array $classes, array $bodies, int $first, int $last): bool
    {
        $class = $this->classOf($nodes, $function);
        if (null === $class || !isset($classes[$class->id])) {
            return false;
        }

        [$own, $methods] = $classes[$class->id];
        foreach ($this->outsideClasses($bodies, $first, $last) as $i) {
            if (!$tokens->is($i, T_DOUBLE_COLON) || !in_array(strtolower($tokens->all[(int) $tokens->previous($i)]->text), $own, true)) {
                continue;
            }

            $method = $tokens->next($i);
            if (null !== $method && isset($methods[strtolower($tokens->all[$method]->text)]) && $tokens->is($tokens->next($method), ord('('))) {
                return true;
            }
        }

        return false;
    }

    /** `(function () {})->bindTo($a)`, `->call($a)` and `Closure::bind(function () {}, $a)`. */
    private function isBound(Tokens $tokens, Nodes $nodes, Node $function): bool
    {
        // Parentheses around the closure alone, not those of a call it is passed to.
        $wrapped = $function;
        while (NodeKind::Parenthesized === ($parent = $nodes->parent($wrapped))?->kind) {
            $wrapped = $parent;
        }

        $first = $nodes->first($wrapped);
        $last = $nodes->last($wrapped);
        if (null === $first || null === $last) {
            return false;
        }

        $after = $tokens->next($last);
        if ($tokens->is($after, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)) {
            $method = $tokens->next((int) $after);
            if (null !== $method && in_array(strtolower($tokens->all[$method]->text), ['bindto', 'call'], true)) {
                // Whatever it is bound to, as PHP-CS-Fixer.
                return true;
            }
        }

        if (null === $parent || !$this->isArgumentOfClosureBind($nodes, $parent)) {
            return false;
        }

        // By name, the arguments come in any order.
        if (NodeKind::NamedArgument === $parent->kind) {
            return true;
        }

        return (
            $tokens->is($tokens->previous($first), ord('('))
                && $tokens->is($after, ord(','))
                && !$this->isNull($tokens, $tokens->next((int) $after))
        );
    }

    private function isArgumentOfClosureBind(Nodes $nodes, Node $argument): bool
    {
        if (NodeKind::PositionalArgument !== $argument->kind && NodeKind::NamedArgument !== $argument->kind) {
            return false;
        }

        // The argument stands in an `Argument`, that in the list, and that in the call.
        $call = $argument;
        for ($level = 0; $level < 3 && null !== $call; ++$level) {
            $call = $nodes->parent($call);
        }

        if (NodeKind::StaticMethodCall !== $call?->kind) {
            return false;
        }

        $class = $nodes->children($call)[0] ?? null;
        $method = $nodes->child($call, NodeKind::ClassLikeMemberSelector);

        return (
            null !== $class
                && null !== $method
                && 'closure' === strtolower(ltrim($nodes->text($class), '\\'))
                && 'bind' === strtolower($nodes->text($method))
        );
    }

    private function isNull(Tokens $tokens, ?int $index): bool
    {
        return null !== $index && 'null' === strtolower($tokens->all[$index]->text);
    }
}
