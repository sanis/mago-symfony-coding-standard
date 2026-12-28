<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\PHPVersion;
use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Span;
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
        if (!$tokens->parses) {
            return;
        }

        $nodes = CurrentFile::nodes($tokens, $file);
        foreach ($nodes->of(NodeKind::Closure) as $closure) {
            $body = $nodes->child($closure, NodeKind::Block);
            $first = $nodes->first($closure);
            if (null === $body || null === $first || !$this->canReplace($tokens, $nodes, $closure, $first, $file->phpVersion)) {
                continue;
            }

            $open = $nodes->first($body);
            $close = $nodes->last($body);
            if (null === $open || null === $close) {
                continue;
            }

            $return = $open + ($tokens->is($open + 1, T_WHITESPACE) ? 2 : 1);
            $end = $close - ($tokens->is($close - 1, T_WHITESPACE) ? 2 : 1);
            if (!$tokens->is($return, T_RETURN) || !$tokens->is($end, ord(';'))) {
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

                $rewrite->deleteWhitespaceBefore($start);
                for ($i = $start; $i <= $last; ++$i) {
                    if ($tokens->is($i, '&', T_COMMENT, T_DOC_COMMENT)) {
                        continue 2;
                    }

                    $rewrite->delete($i);
                }
            }

            // An arrow would capture a variable the closure did not import.
            $locals = ['$this' => true];
            for ($i = $first; $i < $open; ++$i) {
                if ($i !== $keyword && $tokens->is($i, T_FUNCTION, T_FN)) {
                    continue 2;
                }

                if ($i > $keyword && $tokens->is($i, T_VARIABLE)) {
                    $locals[$tokens->all[$i]->text] = true;
                }
            }

            for ($i = $return + 1; $i < $end; ++$i) {
                if (
                    $tokens->is($i, ord('{'), ord(';'), T_CLOSE_TAG, T_DOLLAR_OPEN_CURLY_BRACES)
                    || $tokens->is($i, T_VARIABLE)
                    && !isset($locals[$tokens->all[$i]->text])
                    && !in_array($tokens->all[$i]->text, FunctionBodies::SUPERGLOBALS, true)
                    && (
                        !$tokens->is($tokens->previous($i), T_DOUBLE_COLON)
                        || $tokens->is($tokens->next($i), '(')
                    )
                    || null !== $use
                    && FunctionBodies::isIndirect($tokens, $i)
                    || $this->readsLocals($tokens, $file, $i)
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

    private function readsLocals(Tokens $tokens, SourceFile $file, int $index): bool
    {
        if (
            !$tokens->is($index, T_STRING, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE)
            || !$tokens->is($tokens->next($index), '(')
            || $tokens->is($tokens->previous($index), T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON)
        ) {
            return false;
        }

        $token = $tokens->all[$index];
        $resolved = $file->getResolvedName(new Span($token->pos, $token->pos + strlen($token->text)));
        $name = $resolved?->imported ? $resolved->name : $token->text;
        if ($token->is(T_NAME_RELATIVE)) {
            $name = substr($token->text, strlen('namespace\\'));
        }

        return in_array(strtolower(ltrim($name, '\\')), ['compact', 'get_defined_vars'], true);
    }

    private function canReplace(Tokens $tokens, Nodes $nodes, Node $closure, int $first, PHPVersion $php): bool
    {
        // An arrow can swallow the next operator. It also needs parentheses after a pipe.
        $last = $nodes->last($closure);
        if (null === $last || $tokens->is($tokens->previous($first), '|>') || !$tokens->is($tokens->next($last), ord(';'), ord(','), ord(')'), ord(']'), ord('}'), T_CLOSE_TAG)) {
            return false;
        }

        for ($parent = $nodes->parent($closure); null !== $parent; $parent = $nodes->parent($parent)) {
            // Before PHP 8.6 an outer arrow can capture a nested arrow's parameters.
            if (NodeKind::ArrowFunction === $parent->kind && !$php->isAtLeast(PHPVersion::fromParts(8, 6))) {
                return false;
            }

            if (in_array($parent->kind, [NodeKind::Attribute, NodeKind::Constant, NodeKind::ClassLikeConstant, NodeKind::PropertyConcreteItem, NodeKind::FunctionLikeParameterDefaultValue, NodeKind::EnumCase], true)) {
                return false;
            }

            if (NodeKind::Block === $parent->kind) {
                break;
            }
        }

        return true;
    }
}
