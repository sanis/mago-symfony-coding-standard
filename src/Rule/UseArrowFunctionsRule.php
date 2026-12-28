<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\OptInRuleInterface;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\FunctionBodies;
use Sanis\MagoSymfony\Syntax\Nodes;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/** Ported from UseArrowFunctionsFixer (MIT, see THIRD_PARTY_NOTICES.md). */
final class UseArrowFunctionsRule extends AbstractTokenRule implements OptInRuleInterface
{
    protected function fixerName(): string
    {
        return 'use_arrow_functions';
    }

    protected function name(): string
    {
        return 'Arrow functions';
    }

    protected function message(): string
    {
        return 'Use an arrow function for this closure.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = CurrentFile::nodes($tokens, $file);
        foreach ($nodes->of(NodeKind::Closure) as $closure) {
            $body = $nodes->child($closure, NodeKind::Block);
            $first = $nodes->first($closure);
            if (null === $body || null === $first || !$this->canReplace($tokens, $nodes, $closure, $first)) {
                continue;
            }

            $open = $nodes->first($body);
            $close = $nodes->last($body);
            if (null === $open || null === $close) {
                continue;
            }

            $return = $open + ($tokens->is($open + 1, T_WHITESPACE) ? 2 : 1);
            $end = $close - ($tokens->is($close - 1, T_WHITESPACE) ? 2 : 1);
            if (!$tokens->is($return, T_RETURN) || !$tokens->is($end, ';')) {
                continue;
            }

            $keyword = $first;
            while ($tokens->is($keyword, T_ATTRIBUTE, T_STATIC)) {
                if ($tokens->is($keyword, T_ATTRIBUTE)) {
                    $keyword = $tokens->blockEnd($keyword) ?? $open;
                }

                $keyword = $tokens->next($keyword) ?? $open;
            }

            if (!$tokens->is($keyword, T_FUNCTION)) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $use = $nodes->child($closure, NodeKind::ClosureUseClause);
            if (null !== $use) {
                $start = $nodes->first($use);
                $last = $nodes->last($use);
                if (null === $start || null === $last) {
                    continue;
                }

                if ($tokens->is($start - 1, T_WHITESPACE)) {
                    --$start;
                }

                for ($i = $start; $i <= $last; ++$i) {
                    if ($tokens->is($i, '&', T_COMMENT, T_DOC_COMMENT)) {
                        continue 2;
                    }

                    $rewrite->delete($i);
                }
            }

            // An arrow would capture a variable the closure did not import.
            $locals = ['$this' => true];
            for ($i = $keyword + 1; $i < $open; ++$i) {
                if ($tokens->is($i, T_VARIABLE)) {
                    $locals[$tokens->all[$i]->text] = true;
                }
            }

            for ($i = $return + 1; $i < $end; ++$i) {
                if (
                    $tokens->is($i, '{', ';')
                    || $tokens->is($i, T_VARIABLE)
                    && !isset($locals[$tokens->all[$i]->text])
                    || null !== $use
                    && FunctionBodies::isIndirect($tokens, $i)
                ) {
                    continue 2;
                }
            }

            $bare = $tokens->next($return) === $end;
            if ($bare && 'void' === strtolower($tokens->all[(int) $tokens->previous($open)]->text)) {
                continue;
            }

            $rewrite->replace($keyword, 'fn');
            $rewrite->replace($open, $bare ? '=> null' : '=>');
            $rewrite->delete(...range($open + 1, $return));
            $rewrite->delete(...range($end, $close));

            yield $keyword => $rewrite;
        }
    }

    private function canReplace(Tokens $tokens, Nodes $nodes, Node $closure, int $first): bool
    {
        // An arrow can swallow the next operator. It also needs parentheses after a pipe.
        $last = $nodes->last($closure);
        if (null === $last || $tokens->is($tokens->previous($first), '|>') || !$tokens->is($tokens->next($last), ';', ',', ')', ']', '}', T_CLOSE_TAG)) {
            return false;
        }

        for ($parent = $nodes->parent($closure); null !== $parent; $parent = $nodes->parent($parent)) {
            if (NodeKind::Attribute === $parent->kind) {
                return false;
            }

            if (NodeKind::Block === $parent->kind) {
                break;
            }
        }

        return true;
    }
}
