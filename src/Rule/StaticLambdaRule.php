<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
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
 * class through `self::` or the like, and one that is bound to an object where
 * it stands.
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
        $nodes = new Nodes($tokens, $file);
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
            $end = $nodes->last($function);
            if (
                null === $first
                || null === $last
                || null === $end
                || $this->mayReachThis($tokens, $nodes, $first, $last)
                || $this->callsInstanceMethod($tokens, $nodes, $function, $first, $last)
                || $this->isBound($tokens, $keyword, $end)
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

    private function mayReachThis(Tokens $tokens, Nodes $nodes, int $first, int $last): bool
    {
        // The methods of a class have a `$this` of their own.
        $skipped = [];
        foreach ($nodes->of(...FunctionBodies::CLASS_LIKE) as $class) {
            $open = FunctionBodies::classBody($tokens, $nodes, $class);
            if (null !== $open && $open > $first) {
                $skipped[$open] = $tokens->blockEnd($open) ?? $open;
            }
        }

        for ($i = $first; $i <= $last; ++$i) {
            if (isset($skipped[$i])) {
                $i = $skipped[$i];

                continue;
            }

            $token = $tokens->all[$i];
            if (
                $token->is(T_VARIABLE)
                && '$this' === strtolower($token->text)
                || $token->is(T_STRING)
                && 'parent' === strtolower($token->text)
                || FunctionBodies::isIndirect($tokens, $i)
            ) {
                return true;
            }
        }

        return false;
    }

    /** Whether the body calls a method that the class around declares without `static`. */
    private function callsInstanceMethod(Tokens $tokens, Nodes $nodes, Node $function, int $first, int $last): bool
    {
        $class = null;
        foreach ($nodes->file->getAncestors($function) as $ancestor) {
            if (in_array($ancestor->kind, [NodeKind::Class_, NodeKind::Trait, NodeKind::Enum, NodeKind::AnonymousClass], true)) {
                $class = $ancestor;

                break;
            }
        }

        if (null === $class) {
            return false;
        }

        $methods = [];
        foreach ($nodes->file->getDescendants($class, NodeKind::Method) as $method) {
            $name = $nodes->child($method, NodeKind::LocalIdentifier);
            $static = false;
            foreach ($nodes->children($method) as $child) {
                $static = $static || NodeKind::Modifier === $child->kind && 'static' === strtolower($nodes->text($child));
            }

            if (null !== $name && !$static) {
                $methods[strtolower($nodes->text($name))] = true;
            }
        }

        for ($i = $first; $i <= $last; ++$i) {
            if (!$tokens->is($i, T_DOUBLE_COLON)) {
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
    private function isBound(Tokens $tokens, int $keyword, int $end): bool
    {
        $after = $tokens->next($end);
        while ($tokens->is($after, ord(')'))) {
            $after = $tokens->next((int) $after);
        }

        if ($tokens->is($after, T_OBJECT_OPERATOR)) {
            $method = $tokens->next((int) $after);
            if (null !== $method && in_array(strtolower($tokens->all[$method]->text), ['bindto', 'call'], true)) {
                return !$this->isNull($tokens, $tokens->next((int) $tokens->next($method)));
            }
        }

        $open = $tokens->previous($keyword);
        $name = null === $open || !$tokens->is($open, ord('(')) ? null : $tokens->previous($open);
        if (null === $name || 'bind' !== strtolower($tokens->all[$name]->text) || !$tokens->is($tokens->previous($name), T_DOUBLE_COLON)) {
            return false;
        }

        $comma = $tokens->next($end);

        return $tokens->is($comma, ord(',')) && !$this->isNull($tokens, $tokens->next((int) $comma));
    }

    private function isNull(Tokens $tokens, ?int $index): bool
    {
        return null !== $index && 'null' === strtolower($tokens->all[$index]->text);
    }
}
