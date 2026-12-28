<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Nodes;
use Sanis\MagoSymfony\Syntax\Operands;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_unreachable_default_argument_value`: a parameter before one
 * that is required loses its default value, unless a `null` default is what
 * makes its type accept `null`.
 *
 * Ported from `NoUnreachableDefaultArgumentValueFixer` (MIT, see
 * THIRD_PARTY_NOTICES.md).
 */
final class NoUnreachableDefaultArgumentValueRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'no_unreachable_default_argument_value';
    }

    protected function name(): string
    {
        return 'No unreachable default argument value';
    }

    protected function message(): string
    {
        return 'A parameter before a required one cannot use its default value.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = CurrentFile::nodes($tokens, $file);
        foreach ($nodes->of(NodeKind::FunctionLikeParameterList) as $list) {
            $required = false;
            foreach (array_reverse($nodes->children($list)) as $parameter) {
                if (NodeKind::FunctionLikeParameter !== $parameter->kind || $this->isVariadic($tokens, $nodes, $parameter)) {
                    continue;
                }

                $default = $nodes->child($parameter, NodeKind::FunctionLikeParameterDefaultValue);
                if (null === $default) {
                    $required = true;

                    continue;
                }

                if (!$required || $this->givesNull($tokens, $nodes, $parameter, $default)) {
                    continue;
                }

                $first = $nodes->first($default);
                $last = $nodes->last($default);
                if (null === $first || null === $last) {
                    continue;
                }

                $rewrite = new Rewrite($tokens);
                for ($i = $first; $i <= $last; ++$i) {
                    if ($tokens->all[$i]->isIgnorable()) {
                        continue;
                    }

                    // The whitespace before it goes too, unless it follows a comment.
                    if ($tokens->is($i - 1, T_WHITESPACE) && !$tokens->is($i - 2, T_COMMENT, T_DOC_COMMENT)) {
                        $rewrite->delete($i - 1);
                    }

                    $rewrite->delete($i);
                }

                yield $first => $rewrite;
            }
        }
    }

    private function isVariadic(Tokens $tokens, Nodes $nodes, Node $parameter): bool
    {
        // A default or an attribute may unpack with `...` too.
        $variable = $nodes->child($parameter, NodeKind::DirectVariable);
        $name = null === $variable ? null : $nodes->first($variable);

        return null !== $name && $tokens->is($tokens->previous($name), T_ELLIPSIS);
    }

    /** Whether the default `null` makes a type accept `null` that does not say so. */
    private function givesNull(Tokens $tokens, Nodes $nodes, Node $parameter, Node $default): bool
    {
        $type = $nodes->child($parameter, NodeKind::Hint);
        if (null === $type || '=null' !== $this->code($tokens, $nodes, $default)) {
            return false;
        }

        $name = $this->code($tokens, $nodes, $type);

        return !str_starts_with($name, '?') && !in_array('null', explode('|', $name), true);
    }

    /** A node's code in lowercase, without comments and whitespace. */
    private function code(Tokens $tokens, Nodes $nodes, Node $node): string
    {
        $first = $nodes->first($node);
        $last = $nodes->last($node);

        return null === $first || null === $last ? '' : strtolower(implode('', Operands::code($tokens, $first, $last)));
    }
}
