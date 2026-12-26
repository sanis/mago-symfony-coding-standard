<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Syntax;

use Mago\Sdk\Span;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;

/**
 * What one named class declares, with every name resolved.
 *
 * It says nothing about what the class inherits: a rule sees one file.
 */
final class ClassDeclaration
{
    private const ABSTRACT_CONTROLLER = 'Symfony\Bundle\FrameworkBundle\Controller\AbstractController';

    private const ROUTE = ['Symfony\Component\Routing\Attribute\Route', 'Symfony\Component\Routing\Annotation\Route'];

    /**
     * @param list<string>          $parents          at most one
     * @param list<string>          $interfaces
     * @param list<string>          $traits
     * @param list<string>          $attributes       of the class itself
     * @param list<string>          $methods          names
     * @param list<string>          $methodAttributes of all methods together
     */
    private function __construct(
        public readonly Node $node,
        public readonly string $name,
        public readonly string $namespace,
        public readonly Span $nameSpan,
        public readonly bool $abstract,
        public readonly array $parents,
        public readonly array $interfaces,
        public readonly array $traits,
        public readonly array $attributes,
        public readonly array $methods,
        public readonly array $methodAttributes,
    ) {
    }

    /** @return list<self> every class of the file, anonymous ones aside */
    public static function all(SourceFile $file): array
    {
        return array_map(
            static fn (Node $node): self => self::of($file, $node),
            $file->getNodes(NodeKind::Class_),
        );
    }

    /** Whether the namespace has this segment, as `App\Controller\Admin` has `Controller`. */
    public function isIn(string $directory): bool
    {
        return in_array($directory, explode('\\', $this->namespace), true);
    }

    public function extends(string ...$classes): bool
    {
        return [] !== array_intersect($this->parents, $classes);
    }

    public function implements(string ...$interfaces): bool
    {
        return [] !== array_intersect($this->interfaces, $interfaces);
    }

    public function usesTrait(string ...$traits): bool
    {
        return [] !== array_intersect($this->traits, $traits);
    }

    /** Whether it names no parent and no interface, so it cannot inherit anything. */
    public function standsAlone(): bool
    {
        return [] === $this->parents && [] === $this->interfaces;
    }

    public function hasAttribute(string ...$names): bool
    {
        return [] !== array_intersect([...$this->attributes, ...$this->methodAttributes], $names);
    }

    public function hasMethod(string $name): bool
    {
        return in_array(strtolower($name), array_map(strtolower(...), $this->methods), true);
    }

    /** An HTTP controller, by its base class, its routes, or its name and directory. */
    public function isController(): bool
    {
        if ($this->isIn('Tests')) {
            return false;
        }

        return (
            $this->extends(self::ABSTRACT_CONTROLLER)
                || $this->hasAttribute(...self::ROUTE)
                || (str_ends_with($this->name, 'Controller') && $this->isIn('Controller'))
        );
    }

    private static function of(SourceFile $file, Node $node): self
    {
        $name = '';
        $fqn = '';
        $nameSpan = $node->span;
        $abstract = false;
        $parents = [];
        $interfaces = [];
        $traits = [];
        $attributes = [];
        $methods = [];
        $methodAttributes = [];
        foreach ($file->getChildren($node) as $child) {
            switch ($child->kind) {
                case NodeKind::LocalIdentifier:
                    $name = $file->getText($child);
                    $fqn = $file->getResolvedName($child)->name ?? $name;
                    $nameSpan = $child->span;
                    break;
                case NodeKind::Modifier:
                    $abstract = $abstract || 'abstract' === strtolower($file->getText($child));
                    break;
                case NodeKind::Extends:
                    $parents = self::names($file, $child);
                    break;
                case NodeKind::Implements:
                    $interfaces = self::names($file, $child);
                    break;
                case NodeKind::AttributeList:
                    $attributes = [...$attributes, ...self::attributeNames($file, $child)];
                    break;
                case NodeKind::ClassLikeMember:
                    $member = $file->getChildren($child)[0] ?? null;
                    if (NodeKind::TraitUse === $member?->kind) {
                        $traits = [...$traits, ...self::names($file, $member)];
                    }

                    if (NodeKind::Method !== $member?->kind) {
                        break;
                    }

                    foreach ($file->getChildren($member) as $part) {
                        if (NodeKind::LocalIdentifier === $part->kind) {
                            $methods[] = $file->getText($part);
                        } elseif (NodeKind::AttributeList === $part->kind) {
                            $methodAttributes = [...$methodAttributes, ...self::attributeNames($file, $part)];
                        }
                    }

                    break;
                default:
                    break;
            }
        }

        $namespace = substr($fqn, 0, (int) strrpos($fqn, '\\'));

        return new self($node, $name, $namespace, $nameSpan, $abstract, $parents, $interfaces, $traits, $attributes, $methods, $methodAttributes);
    }

    /** @return list<string> */
    private static function names(SourceFile $file, Node $clause): array
    {
        $names = [];
        foreach ($file->getChildren($clause) as $child) {
            if (NodeKind::Identifier === $child->kind) {
                $names[] = ltrim($file->getResolvedName($child)->name ?? $file->getText($child), '\\');
            }
        }

        return $names;
    }

    /** @return list<string> */
    private static function attributeNames(SourceFile $file, Node $list): array
    {
        return array_map(
            static fn (Node $attribute): string => ltrim($file->getResolvedName($attribute)->name ?? '', '\\'),
            $file->getDescendants($list, NodeKind::Attribute),
        );
    }
}
