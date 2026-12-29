<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Analysis;

use Mago\Sdk\Analyzer\FileAnalysisRequirement;
use Mago\Sdk\Analyzer\Metadata\FunctionLikeMetadata;
use Mago\Sdk\Analyzer\Metadata\MemberIdentifier;
use Mago\Sdk\Analyzer\Metadata\MetadataFlags;
use Mago\Sdk\Analyzer\Metadata\TypeMetadata;
use Mago\Sdk\Analyzer\NodeAnalysisContext;
use Mago\Sdk\Analyzer\NodeAnalysisHook;
use Mago\Sdk\Analyzer\Plugin;
use Mago\Sdk\Analyzer\PluginDefinition;
use Mago\Sdk\Analyzer\PluginRegistry;
use Mago\Sdk\Analyzer\Type\GenericParameterType;
use Mago\Sdk\Analyzer\Type\NamedObjectType;
use Mago\Sdk\PHPVersion;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\NodeKind;

final class MissingGenerics implements Plugin, NodeAnalysisHook
{
    public const CODE = 'missing-arguments';

    // Only stubs also checked as missingType.generics by PHPStan. In
    // particular, bare Traversable is an iterable-value issue instead.
    private const BUILTINS = [
        'appenditerator',
        'arrayaccess',
        'arrayiterator',
        'arrayobject',
        'cachingiterator',
        'callbackfilteriterator',
        'domnodelist',
        'ds\collection',
        'ds\deque',
        'ds\map',
        'ds\pair',
        'ds\priorityqueue',
        'ds\queue',
        'ds\sequence',
        'ds\set',
        'ds\stack',
        'ds\vector',
        'fiber',
        'filteriterator',
        'infiniteiterator',
        'iteratoriterator',
        'limititerator',
        'norewinditerator',
        'outeriterator',
        'parle\stack',
        'recursivearrayiterator',
        'recursivecallbackfilteriterator',
        'recursiveiterator',
        'recursiveiteratoriterator',
        'reflectionattribute',
        'regexiterator',
        'seekableiterator',
        'spldoublylinkedlist',
        'splfixedarray',
        'splheap',
        'splmaxheap',
        'splminheap',
        'splobjectstorage',
        'splpriorityqueue',
        'splqueue',
        'splstack',
        'weakmap',
        'weakreference',
    ];

    public function getDefinition(): PluginDefinition
    {
        return new PluginDefinition('symfony-generics', 'Missing generic arguments', 'Report types used without their required template arguments.', defaultEnabled: false);
    }

    public function register(PluginRegistry $registry): void
    {
        $registry->registerNodeAnalysisHook($this);
    }

    public function getTargets(): array
    {
        return [NodeKind::Function, NodeKind::Class_, NodeKind::Interface, NodeKind::Trait, NodeKind::Enum];
    }

    public function getRequirements(): array
    {
        return [FileAnalysisRequirement::TargetSubtree];
    }

    public function analyze(NodeAnalysisContext $context): void
    {
        foreach ($context->source->getChildren($context->node) as $child) {
            if (NodeKind::LocalIdentifier === $child->kind) {
                $name = $context->source->getResolvedName($child)?->name;

                break;
            }
        }

        if (!isset($name)) {
            return;
        }

        $codebase = $context->codebase;
        if (NodeKind::Function === $context->node->kind) {
            $function = $codebase->getFunction($name);
            if (null !== $function) {
                self::signature($context, $function);
            }

            return;
        }

        $class = $codebase->getClassLike($name);
        if (null === $class) {
            return;
        }

        $member = static fn (string $member): MemberIdentifier => new MemberIdentifier($name, $member);
        foreach ($codebase->getMultipleMethods(array_map($member, $class->methods)) as $method) {
            if (null !== $method) {
                self::signature($context, $method);
            }
        }

        foreach ($codebase->getMultipleProperties(array_map($member, $class->properties)) as $property) {
            // A promoted property is already covered by the constructor.
            if (null !== $property && !$property->flags->contains(MetadataFlags::PROMOTED_PROPERTY)) {
                self::check($context, $property->type, 'Property '.$property->name);
            }
        }
    }

    private static function signature(NodeAnalysisContext $context, FunctionLikeMetadata $function): void
    {
        foreach ($function->parameters as $parameter) {
            self::check($context, $parameter->type, 'Parameter '.$parameter->name);
        }

        self::check($context, $function->returnType, 'Return type');
    }

    private static function check(NodeAnalysisContext $context, ?TypeMetadata $type, string $position): void
    {
        // Effective types include inherited PHPDoc. Report at the declaration
        // that owns the type, never again at an inheriting class.
        if (null === $type || $type->inferred || $type->location->file !== $context->source->path || (NodeKind::Function !== $context->node->kind && !$context->node->span->contains($type->location->span))) {
            return;
        }

        $names = iterator_to_array(self::rawNames($type->type));
        foreach ($context->codebase->getMultipleClassLikes(array_values($names)) as $class) {
            if (null === $class || [] === $class->templates || ($class->flags->contains(MetadataFlags::BUILTIN) && !self::builtin($class->name, $context->phpVersion))) {
                continue;
            }

            $required = [];
            foreach ($class->templates as $template) {
                if (null === $template->default) {
                    $required[] = $template->name;
                }
            }

            if ([] !== $required) {
                $message = sprintf('%s uses %s without specifying %s.', $position, $class->originalName, implode(', ', $required));
                $context->report(Level::Warning, self::CODE, Issue::new($message, $type->location->span));
            }
        }
    }

    private static function builtin(string $name, PHPVersion $version): bool
    {
        if (!in_array($name, self::BUILTINS, true)) {
            return false;
        }

        return match ($name) {
            'fiber' => $version->isAtLeast(PHPVersion::fromParts(8, 1)),
            'weakmap', 'reflectionattribute' => $version->major() >= 8,
            'weakreference' => $version->isAtLeast(PHPVersion::fromParts(7, 4)),
            'callbackfilteriterator', 'recursivecallbackfilteriterator' => $version->isAtLeast(PHPVersion::fromParts(5, 4)),
            'spldoublylinkedlist', 'splfixedarray', 'splheap', 'splmaxheap', 'splminheap', 'splpriorityqueue', 'splqueue', 'splstack' => $version->isAtLeast(PHPVersion::fromParts(5, 3)),
            default => true,
        };
    }

    /**
     * @param object|array<array-key, mixed> $type
     *
     * @return \Generator<string, string>
     */
    private static function rawNames(object|array $type): \Generator
    {
        if ($type instanceof NamedObjectType && !$type->static && !$type->isThis && null === $type->parameters) {
            yield strtolower($type->name) => $type->name;
        }

        if ($type instanceof GenericParameterType) {
            yield from self::rawNames($type->intersections ?? []);

            return;
        }

        foreach (is_array($type) ? $type : get_object_vars($type) as $child) {
            if (is_array($child) || is_object($child)) {
                yield from self::rawNames($child);
            }
        }
    }
}
