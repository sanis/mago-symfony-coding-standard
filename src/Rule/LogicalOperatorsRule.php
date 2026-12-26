<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Nodes;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `logical_operators`: `and` becomes `&&` and `or` becomes `||`.
 *
 * Ported from `LogicalOperatorsFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class LogicalOperatorsRule extends AbstractTokenRule
{
    private const LOGICAL = ['and', 'or', 'xor', '&&', '||'];

    private const COMPOUND_ASSIGNMENTS = [T_PLUS_EQUAL, T_MINUS_EQUAL, T_MUL_EQUAL, T_DIV_EQUAL, T_MOD_EQUAL, T_POW_EQUAL, T_CONCAT_EQUAL, T_AND_EQUAL, T_OR_EQUAL, T_XOR_EQUAL, T_SL_EQUAL, T_SR_EQUAL, T_COALESCE_EQUAL];

    protected function fixerName(): string
    {
        return 'logical_operators';
    }

    protected function name(): string
    {
        return 'Logical operators';
    }

    protected function message(): string
    {
        return 'Use `&&` and `||` instead of `and` and `or`.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = new Nodes($tokens, $file);

        // The operators of one expression change together or not at all.
        $expressions = [];
        foreach ($nodes->of(NodeKind::Binary) as $node) {
            $root = $node;
            while (null !== ($parent = $nodes->parent($root)) && in_array($nodes->binary($parent)[1] ?? null, self::LOGICAL, true)) {
                $root = $parent;
            }

            $expressions[$root->id][] = [$root, $node];
        }

        foreach ($expressions as $expression) {
            $rewrite = new Rewrite($tokens);
            $first = null;
            foreach ($expression as [$root, $node]) {
                [$left, $operator, $right] = $nodes->binary($node) ?? [null, null, null];
                if ('and' !== $operator && 'or' !== $operator) {
                    continue;
                }

                // `a || b and c` is `(a || b) && c`, but `a || b && c` is not.
                $looser = 'and' === $operator ? ['||', 'xor'] : ['xor'];
                foreach ([$left, $right] as $operand) {
                    if (in_array($nodes->binary($operand)[1] ?? null, $looser, true)) {
                        continue 3;
                    }
                }

                $index = $nodes->first($nodes->children($node)[1]);
                if (null === $index) {
                    continue 2;
                }

                $rewrite->replace($index, 'and' === $operator ? '&&' : '||');
                $first ??= $index;
            }

            if (null !== $first && !$this->bindsMore($tokens, $nodes, $expression[0][0])) {
                yield $first => $rewrite;
            }
        }
    }

    /**
     * Whether something in the expression binds less tightly than `&&` and `||`,
     * but more than `and` and `or`, or reaches over them.
     */
    private function bindsMore(Tokens $tokens, Nodes $nodes, Node $expression): bool
    {
        $first = $nodes->first($expression);
        $last = $nodes->last($expression);

        // What ends the expression may assign: `a and $b = c` is `a && ($b = c)`.
        $end = $expression;
        while (null !== ($binary = $nodes->binary($end)) && in_array($binary[1], self::LOGICAL, true)) {
            $end = $binary[2];
        }

        if ($end !== $expression && in_array($end->kind, [NodeKind::Assignment, NodeKind::Construct, NodeKind::Yield, NodeKind::ArrowFunction], true)) {
            $start = $nodes->first($end);
            $last = null === $start ? null : $start - 1;
        }

        if (null === $first || null === $last) {
            return true;
        }

        foreach ($nodes->outsideBrackets($first, $last) as $index) {
            if ($tokens->is($index, ord('='), ord('?'), T_COALESCE, T_PRINT, T_YIELD, T_YIELD_FROM, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, T_FN, ...self::COMPOUND_ASSIGNMENTS)) {
                return true;
            }
        }

        return false;
    }
}
