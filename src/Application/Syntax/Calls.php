<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Syntax;

use Mago\Sdk\Syntax\CallExpression;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;

/** The method calls and array literals a rule looks at. */
final class Calls
{
    private function __construct()
    {
    }

    /**
     * The method calls inside a node whose method has one of these names.
     *
     * @return list<array{string, CallExpression}> the name, as written here, and the call
     */
    public static function methods(SourceFile $file, Node $within, string ...$names): array
    {
        $calls = [];
        foreach ($file->getDescendants($within) as $node) {
            if (NodeKind::MethodCall !== $node->kind && NodeKind::NullSafeMethodCall !== $node->kind) {
                continue;
            }

            $call = CallExpression::fromNode($file, $node);
            $called = strtolower($call->getName($file) ?? '');
            foreach ($names as $name) {
                if (strtolower($name) === $called) {
                    $calls[] = [$name, $call];
                }
            }
        }

        return $calls;
    }

    /**
     * The value of a string literal without interpolation, or `null` for any other node.
     * Escapes are left as written, which the checks here do not mind.
     */
    public static function string(SourceFile $file, ?Node $node): ?string
    {
        while (NodeKind::Expression === $node?->kind || NodeKind::Literal === $node?->kind) {
            $node = $file->getChildren($node)[0] ?? null;
        }

        return NodeKind::LiteralString === $node?->kind ? substr($file->getText($node), 1, -1) : null;
    }

    /**
     * The entries of an array literal that have a string key.
     *
     * @return array<string, array{Node, Node}> by key, the key and the value
     */
    public static function entries(SourceFile $file, Node $array): array
    {
        $entries = [];
        foreach (self::elements($file, $array) as $element) {
            if (NodeKind::KeyValueArrayElement !== $element->kind) {
                continue;
            }

            $parts = $file->getChildren($element);
            $key = self::string($file, $parts[0] ?? null);
            if (null !== $key && isset($parts[0], $parts[1])) {
                $entries[$key] = [$parts[0], $parts[1]];
            }
        }

        return $entries;
    }

    /** Whether an array literal unpacks another, so that its keys are not all visible. */
    public static function unpacks(SourceFile $file, Node $array): bool
    {
        foreach (self::elements($file, $array) as $element) {
            if (NodeKind::VariadicArrayElement === $element->kind) {
                return true;
            }
        }

        return false;
    }

    public static function isArray(Node $node): bool
    {
        return NodeKind::Array === $node->kind || NodeKind::LegacyArray === $node->kind;
    }

    /** @return list<Node> */
    private static function elements(SourceFile $file, Node $array): array
    {
        $elements = [];
        foreach ($file->getChildren($array) as $element) {
            $element = NodeKind::ArrayElement === $element->kind ? $file->getChildren($element)[0] ?? null : $element;
            if (null !== $element) {
                $elements[] = $element;
            }
        }

        return $elements;
    }
}
