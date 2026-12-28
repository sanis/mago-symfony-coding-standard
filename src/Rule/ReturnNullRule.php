<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Span;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\TypeNode;
use Sanis\MagoSymfony\Syntax\AbstractReportRule;
use Sanis\MagoSymfony\Syntax\Nodes;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * `return null;` where a function returns a value or null, `return;` where it
 * returns nothing.
 *
 * A native return type leaves nothing to say: PHP refuses to compile the wrong
 * form. Without one, the docblock or the other returns have to show which the
 * function is.
 */
final class ReturnNullRule extends AbstractReportRule
{
    private const FUNCTIONS = [NodeKind::Function, NodeKind::Method, NodeKind::Closure];

    /** Where a `return` or `yield` stops belonging to what is around it. */
    private const SCOPES = [NodeKind::Function, NodeKind::Method, NodeKind::Closure, NodeKind::ArrowFunction, NodeKind::PropertyHook];

    /** Expressions that cannot be what a call of a `void` function gives. */
    private const VALUES = [
        NodeKind::Access,
        NodeKind::AnonymousClass,
        NodeKind::Array,
        NodeKind::ArrayAccess,
        NodeKind::ArrowFunction,
        NodeKind::Assignment,
        NodeKind::Binary,
        NodeKind::Clone,
        NodeKind::Closure,
        NodeKind::CompositeString,
        NodeKind::ConstantAccess,
        NodeKind::Instantiation,
        NodeKind::LegacyArray,
        NodeKind::Literal,
        NodeKind::MagicConstant,
        NodeKind::UnaryPostfix,
        NodeKind::UnaryPrefix,
        NodeKind::Variable,
    ];

    protected function code(): string
    {
        return 'return_null';
    }

    protected function name(): string
    {
        return 'Return null';
    }

    protected function description(): string
    {
        return 'Write `return null;` for a nullable value and `return;` where nothing is returned.';
    }

    protected function reports(SourceFile $file): iterable
    {
        $tokens = CurrentFile::tokens($file->contents);
        $nodes = CurrentFile::nodes($tokens, $file);

        $returns = [];
        foreach ($nodes->of(NodeKind::Return) as $return) {
            $scope = $this->scope($file, $return);
            if (null !== $scope) {
                $returns[$scope->id][] = $return;
            }
        }

        if ([] === $returns) {
            return;
        }

        $generators = [];
        foreach ($nodes->of(NodeKind::Yield) as $yield) {
            $scope = $this->scope($file, $yield);
            if (null !== $scope) {
                $generators[$scope->id] = true;
            }
        }

        foreach ($nodes->of(...self::FUNCTIONS) as $function) {
            if (!isset($returns[$function->id]) || isset($generators[$function->id]) || null !== $nodes->child($function, NodeKind::FunctionLikeReturnTypeHint)) {
                continue;
            }

            $name = $nodes->child($function, NodeKind::LocalIdentifier);
            if (null !== $name && in_array(strtolower($nodes->text($name)), ['__construct', '__destruct'], true)) {
                continue;
            }

            yield from $this->function($nodes, $returns[$function->id], $this->documented($tokens, $nodes, $function));
        }
    }

    /**
     * @param list<Node>        $returns    of one function
     * @param list<string>|null $documented the types of its return tags, lowercased; none where one cannot be read
     *
     * @return iterable<array{Span, string}>
     */
    private function function(Nodes $nodes, array $returns, ?array $documented): iterable
    {
        if ([] === $documented) {
            return;
        }

        $bare = [];
        $nulls = [];
        $hasValue = false;
        foreach ($returns as $return) {
            $expression = $nodes->child($return, NodeKind::Expression);
            if (null === $expression) {
                $bare[] = $return;

                continue;
            }

            $value = $nodes->unwrap($expression);
            while (NodeKind::Parenthesized === $value->kind && null !== ($inner = $nodes->child($value, NodeKind::Expression))) {
                $value = $nodes->unwrap($inner);
            }

            if ('null' === strtolower(ltrim($nodes->text($value), '\\'))) {
                $nulls[] = $return;
            } elseif (in_array($value->kind, self::VALUES, true) && !str_starts_with($nodes->text($value), '@')) {
                $hasValue = true;
            }
        }

        if (['void'] === $documented) {
            // With a value returned as well, the docblock is what is wrong.
            foreach ($hasValue ? [] : $nulls as $return) {
                yield [$return->span, 'Write `return;` in a function that returns nothing.'];
            }

            return;
        }

        if (null !== $documented && in_array('void', $documented, true)) {
            return;
        }

        $nullable = null !== $documented && [] !== array_filter($documented, static fn (string $type): bool => 'null' === $type || str_starts_with($type, '?'));
        if (!$nullable && !$hasValue) {
            return;
        }

        foreach ($bare as $return) {
            yield [$return->span, 'Write `return null;` where the function returns a value or null.'];
        }
    }

    private function scope(SourceFile $file, Node $node): ?Node
    {
        for ($parent = $file->getParent($node); null !== $parent; $parent = $file->getParent($parent)) {
            if (in_array($parent->kind, self::SCOPES, true)) {
                return $parent;
            }
        }

        return null;
    }

    /** @return list<string>|null */
    private function documented(Tokens $tokens, Nodes $nodes, Node $function): ?array
    {
        $keyword = $nodes->first($function);
        while (null !== $keyword && !$tokens->is($keyword, T_FUNCTION)) {
            $end = $tokens->is($keyword, T_ATTRIBUTE) ? $tokens->blockEnd($keyword) : $keyword;
            $keyword = null === $end ? null : $tokens->next($end);
        }

        for ($i = null === $keyword ? -1 : $keyword - 1; $i >= 0; --$i) {
            if ($tokens->is($i, T_DOC_COMMENT)) {
                return $this->returnTypes($tokens->all[$i]->text);
            }

            if (']' === $tokens->all[$i]->text) {
                $start = $tokens->blockStart($i);
                if (!$tokens->is($start, T_ATTRIBUTE)) {
                    return null;
                }

                $i = (int) $start;
            } elseif (!$tokens->is($i, T_WHITESPACE, T_COMMENT, T_PUBLIC, T_PROTECTED, T_PRIVATE, T_FINAL, T_ABSTRACT, T_STATIC)) {
                return null;
            }
        }

        return null;
    }

    /** @return list<string>|null */
    private function returnTypes(string $docBlock): ?array
    {
        $tags = (new DocBlock($docBlock))->getAnnotationsOfType(['return', 'phpstan-return', 'psalm-return']);
        if ([] === $tags) {
            return null;
        }

        $types = [];
        foreach ($tags as $tag) {
            $content = $tag->getTypesContent();
            if (null === $content) {
                return [];
            }

            array_push($types, ...$this->members(strtolower(trim($content))));
        }

        return array_values(array_unique($types));
    }

    /** @return list<string> the members of a type, those in parentheses included */
    private function members(string $type): array
    {
        try {
            $members = (new TypeNode($type))->getTypes();
        } catch (\UnexpectedValueException) {
            return 1 === preg_match('/\bvoid\b/', $type) ? [$type, 'void'] : [$type];
        }

        $types = [];
        foreach ($members as $member) {
            $parenthesized = str_starts_with($member, '(') && str_ends_with($member, ')');
            array_push($types, ...$parenthesized ? $this->members(trim(substr($member, 1, -1))) : [$member]);
        }

        return $types;
    }
}
