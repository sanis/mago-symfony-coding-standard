<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;

/** Mago's syntax tree of one file, seen through its tokens. */
final class Nodes
{
    /** @var array<int, int> token index by the offset it starts at */
    private array $starts = [];

    /** @var array<int, int> token index by the offset it ends at */
    private array $ends = [];

    public function __construct(
        private readonly Tokens $tokens,
        public readonly SourceFile $file,
    ) {
        foreach ($tokens->all as $index => $token) {
            $this->starts[$token->pos] = $index;
            $this->ends[$token->pos + strlen($token->text)] = $index;
        }
    }

    /** @return list<Node> */
    public function of(NodeKind ...$kinds): array
    {
        $nodes = [];
        foreach ($kinds as $kind) {
            $nodes = [...$nodes, ...$this->file->getNodes($kind)];
        }

        return $nodes;
    }

    /** The first token of a node; null when the tokens and the tree disagree. */
    public function first(Node $node): ?int
    {
        return $this->starts[$node->span->start] ?? null;
    }

    /** The last token of a node; null when the tokens and the tree disagree. */
    public function last(Node $node): ?int
    {
        return $this->ends[$node->span->end] ?? null;
    }

    public function text(Node $node): string
    {
        return $this->file->getText($node);
    }

    /** @return list<Node> */
    public function children(Node $node): array
    {
        return $this->file->getChildren($node);
    }

    public function child(Node $node, NodeKind $kind): ?Node
    {
        foreach ($this->file->getChildren($node) as $child) {
            if ($child->kind === $kind) {
                return $child;
            }
        }

        return null;
    }

    /** @return array<int, true> the `]` that end an offset, not an array or a destructuring */
    public function offsets(): array
    {
        $offsets = [];
        foreach ($this->of(NodeKind::ArrayAccess, NodeKind::ArrayAppend) as $node) {
            $index = $this->last($node);
            if (null !== $index) {
                $offsets[$index] = true;
            }
        }

        return $offsets;
    }

    /** What an expression is, without the wrappers the tree puts around it. */
    public function unwrap(Node $node): Node
    {
        while (NodeKind::Expression === $node->kind) {
            $child = $this->file->getChildren($node)[0] ?? null;
            if (null === $child) {
                break;
            }

            $node = $child;
        }

        return $node;
    }

    /** The node around this one, past the wrappers. */
    public function parent(Node $node): ?Node
    {
        $parent = $this->file->getParent($node);
        while (NodeKind::Expression === $parent?->kind) {
            $parent = $this->file->getParent($parent);
        }

        return $parent;
    }

    /**
     * The operands and the operator of a `Binary` node.
     *
     * @return array{Node, string, Node}|null the operator in lowercase
     */
    public function binary(Node $node): ?array
    {
        if (NodeKind::Binary !== $node->kind) {
            return null;
        }

        $children = $this->file->getChildren($node);

        return (
            3 === count($children)
                ? [$this->unwrap($children[0]), strtolower($this->text($children[1])), $this->unwrap($children[2])]
                : null
        );
    }

    /**
     * The tokens of a range that stand outside every pair of brackets in it,
     * the opening brackets included.
     *
     * @return iterable<int>
     */
    public function outsideBrackets(int $first, int $last): iterable
    {
        for ($i = $first; $i <= $last; ++$i) {
            yield $i;

            if ($this->tokens->is($i, ord('('), ord('['), ord('{'), T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES, T_ATTRIBUTE)) {
                $i = $this->tokens->blockEnd($i) ?? $last;
            }
        }
    }
}
