<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Span;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Nodes;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `class_reference_name_casing`: `new \\exception()` becomes
 * `new \\Exception()`. The classes of PHP are those of the PHP that runs the
 * extension.
 *
 * Only names that Mago reads as a class are changed, so constants, labels and
 * named arguments of such a name keep theirs.
 *
 * Ported from `ClassReferenceNameCasingFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class ClassReferenceNameCasingRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'class_reference_name_casing';
    }

    protected function name(): string
    {
        return 'Class reference name casing';
    }

    protected function message(): string
    {
        return 'Write the name of a PHP class in its own casing.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $classes = [];
        foreach (get_declared_classes() as $class) {
            if ((new \ReflectionClass($class))->isInternal()) {
                $classes[strtolower($class)] = $class;
            }
        }

        $nodes = new Nodes($tokens, $file);
        $namespaces = [];
        foreach ($nodes->of(NodeKind::Namespace_) as $namespace) {
            $namespaces[] = [$namespace->span, null !== $nodes->child($namespace, NodeKind::Identifier)];
        }

        // The names each namespace imports, by the namespace's position above;
        // true for an import of its own, false for one in a list or a group.
        $imports = [];
        foreach ($nodes->of(NodeKind::UseItem) as $item) {
            $alias = $nodes->child($item, NodeKind::UseItemAlias);
            $segments = explode('\\', $nodes->text($alias ?? $item));
            $words = preg_split('/\s+/', trim((string) end($segments))) ?: [];
            $list = $nodes->parent($item);
            $alone = NodeKind::UseItemSequence === $list?->kind && 1 === count($nodes->children($list));
            $namespace = $this->namespaceAt($namespaces, $item->span->start);
            $short = strtolower((string) end($words));
            $imports[$namespace][$short] = $alone || ($imports[$namespace][$short] ?? false);
        }

        foreach ($nodes->of(NodeKind::Identifier) as $identifier) {
            $text = $nodes->text($identifier);
            $qualified = str_starts_with($text, '\\');
            $short = $qualified ? substr($text, 1) : $text;
            $lower = strtolower($short);
            $name = $classes[$lower] ?? null;
            if (null === $name || $name === $short) {
                continue;
            }

            $namespace = $this->namespaceAt($namespaces, $identifier->span->start);
            // PHP-CS-Fixer sees only an import of its own. An unqualified name may
            // also be the one a list or a group imports.
            $imported = $imports[$namespace][$lower] ?? null;
            if (true === $imported || !$qualified && (false === $imported || ($namespaces[$namespace][1] ?? false))) {
                continue;
            }

            $index = $nodes->first($identifier);
            if (null === $index || !$this->namesClass($nodes, $identifier) || $this->isSkipped($tokens, $index, $qualified)) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, ($qualified ? '\\' : '').$name);

            yield $index => $rewrite;
        }
    }

    /**
     * The position of the namespace around an offset, -1 outside all of them.
     *
     * @param list<array{Span, bool}> $namespaces
     */
    private function namespaceAt(array $namespaces, int $offset): int
    {
        foreach ($namespaces as $position => [$span]) {
            if ($offset >= $span->start && $offset < $span->end) {
                return $position;
            }
        }

        return -1;
    }

    private function namesClass(Nodes $nodes, Node $identifier): bool
    {
        $parent = $nodes->parent($identifier);

        return match ($parent?->kind) {
            NodeKind::Hint, NodeKind::Extends, NodeKind::Implements, NodeKind::Attribute, NodeKind::TraitUse, NodeKind::TraitUseAbsoluteMethodReference, NodeKind::TraitUseAdaptation, NodeKind::TraitUsePrecedenceAdaptation, NodeKind::Instantiation => true,
            NodeKind::ClassConstantAccess, NodeKind::StaticPropertyAccess, NodeKind::StaticMethodCall, NodeKind::StaticMethodPartialApplication => $identifier->span->start === $parent->span->start,
            NodeKind::Binary => 'instanceof' === ($nodes->binary($parent)[1] ?? null) && $identifier->span->end === $parent->span->end,
            // Only an import of a class outside a group: not `use function` or `use const`.
            NodeKind::UseItem => NodeKind::UseItemSequence === $nodes->parent($parent)?->kind,
            default => false,
        };
    }

    /** Whether the tokens around the name are ones PHP-CS-Fixer leaves it alone between. */
    private function isSkipped(Tokens $tokens, int $index, bool $qualified): bool
    {
        $before = $tokens->previous($index);
        $after = $tokens->next($index);
        if (
            !$qualified
            && $tokens->is($before, T_AS, T_CASE, T_CLASS, T_CONST, T_DOUBLE_ARROW, T_DOUBLE_COLON, T_FUNCTION, T_INTERFACE, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_TRAIT, T_ENUM)
        ) {
            return true;
        }

        // A list item, such as the second of three interfaces.
        if (
            $tokens->is($before, ord(','), ord('('), ord('['), ord('{'), T_ATTRIBUTE, T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES)
            && $tokens->is($after, ord(','), ord(')'), ord(']'), ord('}'))
        ) {
            return true;
        }

        return !$tokens->is($before, T_NEW) && $tokens->is($after, ord('('), ord(';'), T_CLOSE_TAG);
    }
}
