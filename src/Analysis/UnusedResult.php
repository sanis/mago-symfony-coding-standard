<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Analysis;

use Mago\Sdk\Analyzer\FileAnalysisRequirement;
use Mago\Sdk\Analyzer\NodeAnalysisContext;
use Mago\Sdk\Analyzer\NodeAnalysisHook;
use Mago\Sdk\Analyzer\Plugin;
use Mago\Sdk\Analyzer\PluginDefinition;
use Mago\Sdk\Analyzer\PluginRegistry;
use Mago\Sdk\Analyzer\Type;
use Mago\Sdk\Analyzer\Type\CallableType;
use Mago\Sdk\Analyzer\Type\KeyedArrayType;
use Mago\Sdk\Analyzer\Type\ListType;
use Mago\Sdk\Analyzer\Type\MixedType;
use Mago\Sdk\Analyzer\Type\ScalarType;
use Mago\Sdk\Analyzer\Type\SimpleAtomicType;
use Mago\Sdk\Analyzer\Type\SimpleAtomicTypeKind;
use Mago\Sdk\PHPVersion;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;

final class UnusedResult implements Plugin, NodeAnalysisHook
{
    public const CODE = 'unused-result';

    // Selected by hand from the PHP manual, checking discarded calls with
    // PHPStan and leaving ordinary pure calls to Mago's unused-statement.
    private const REPLACEMENTS = ['str_replace', 'str_ireplace'];
    private const ARRAYS = ['array_map', 'array_filter', 'array_reduce', 'array_any', 'array_all', 'array_find', 'array_find_key'];

    public function getDefinition(): PluginDefinition
    {
        return new PluginDefinition('symfony-functions', 'Unused function result', 'Report discarded results of side-effect-free built-in calls.', defaultEnabled: false);
    }

    public function register(PluginRegistry $registry): void
    {
        $registry->registerNodeAnalysisHook($this);
    }

    public function getTargets(): array
    {
        return [NodeKind::ExpressionStatement];
    }

    public function getRequirements(): array
    {
        return [FileAnalysisRequirement::TargetSubtree, FileAnalysisRequirement::SourceText, FileAnalysisRequirement::VariableDefinedness];
    }

    public function analyze(NodeAnalysisContext $context): void
    {
        $source = $context->source;
        $node = self::unwrap($source, $source->getChildren($context->node)[0]);
        if (NodeKind::FunctionCall !== $node->kind) {
            return;
        }

        $call = BuiltinCall::among($context, $node, [...self::REPLACEMENTS, ...self::ARRAYS]);
        if (null === $call) {
            return;
        }

        if (in_array($call->name, self::REPLACEMENTS, true)) {
            // The optional fourth parameter receives the replacement count.
            if (3 !== count($call->arguments) || isset($call->arguments['count'])) {
                return;
            }
        } elseif (!self::pureCallback($context, $call)) {
            return;
        }

        $context->report(Level::Warning, self::CODE, Issue::new(sprintf('The return value of %s() is discarded.', $call->name), $node->span));
    }

    private static function unwrap(SourceFile $source, Node $node): Node
    {
        while (in_array($node->kind, [NodeKind::Expression, NodeKind::Parenthesized, NodeKind::Call, NodeKind::PartialApplication], true)) {
            $node = $source->getChildren($node)[0];
        }

        return $node;
    }

    private static function pureCallback(NodeAnalysisContext $context, BuiltinCall $call): bool
    {
        $arguments = $call->arguments;
        $callback = $arguments['callback'] ?? $arguments['array_map' === $call->name ? 0 : 1] ?? null;
        if (null === $callback) {
            return 'array_filter' === $call->name && [] !== $arguments;
        }

        $type = $context->analysis->getExpressionType($callback);
        if (null === $type || 1 !== count($type->atomicTypes)) {
            return false;
        }

        $version = $context->phpVersion;
        $atom = $type->atomicTypes[0];
        if ($atom instanceof SimpleAtomicType && SimpleAtomicTypeKind::Null === $atom->kind) {
            return 'array_map' === $call->name || ('array_filter' === $call->name && $version->major() >= 8);
        }

        $arity = match ($call->name) {
            'array_map' => count($arguments) - 1,
            'array_filter' => isset($arguments[2]) || isset($arguments['mode']) ? null : 1,
            default => 2,
        };

        if (null === $arity || $arity < 1) {
            return false;
        }

        $name = $type->getLiteralString();
        if (null !== $name) {
            // Unlike first-class callables, string callbacks ignore imports.
            if (str_starts_with($name, '\\') && $version->isAtLeast(PHPVersion::fromParts(5, 3))) {
                $name = substr($name, 1);
            }

            $name = strtolower($name);
        } else {
            $callable = self::unwrap($context->source, $callback);
            if (in_array($callable->kind, [NodeKind::ArrowFunction, NodeKind::Closure], true)) {
                return $atom instanceof CallableType && null !== $atom->signature && SimpleCallback::check($context, $callable, $atom->signature, $arity) && !self::objectInput($context, $call, $callback);
            }

            $name = self::firstClassName($context, $callable);
        }

        $function = null === $name ? null : CallbackBuiltin::signature($context, $name, $arity);
        if (null === $function) {
            return false;
        }

        // Type predicates such as is_object accept objects without conversion.
        $first = $function->parameters[0]->declaredType->type->atomicTypes[0] ?? null;

        return (1 === $arity && $first instanceof MixedType) || !self::objectInput($context, $call, $callback);
    }

    private static function firstClassName(NodeAnalysisContext $context, Node $callable): ?string
    {
        if (NodeKind::FunctionPartialApplication !== $callable->kind || !$context->phpVersion->isAtLeast(PHPVersion::fromParts(8, 1))) {
            return null;
        }

        $source = $context->source;
        [$callee, $list] = $source->getChildren($callable);
        $parts = $source->getChildren($list);

        if (1 !== count($parts) || NodeKind::VariadicPlaceholderArgument !== $source->getChildren($parts[0])[0]->kind) {
            return null;
        }

        return BuiltinCall::name($context, $callee, CallbackBuiltin::NAMES);
    }

    // Even a string parameter can have effects when the array supplies
    // objects: internal calls can invoke __toString() before the body runs.
    private static function objectInput(NodeAnalysisContext $context, BuiltinCall $call, Node $callback): bool
    {
        foreach ($call->arguments as $key => $argument) {
            if ($callback === $argument) {
                continue;
            }

            $type = $context->analysis->getExpressionType($argument);
            if (null === $type) {
                continue;
            }

            if ('array_reduce' === $call->name && (2 === $key || 'initial' === $key)) {
                if (self::hasObjectType($type)) {
                    return true;
                }

                continue;
            }

            foreach ($type->atomicTypes as $array) {
                if (!$array instanceof ListType && !$array instanceof KeyedArrayType) {
                    continue;
                }

                $values = $array instanceof ListType ? $array->elementType : $array->valueType;
                if (null !== $values && self::hasObjectType($values)) {
                    return true;
                }

                foreach (($array instanceof ListType ? $array->knownElements : $array->knownItems) ?? [] as $item) {
                    if (self::hasObjectType($item->type)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    private static function hasObjectType(Type $type): bool
    {
        foreach ($type->atomicTypes as $atom) {
            if (!$atom instanceof ScalarType && !$atom instanceof SimpleAtomicType && !$atom instanceof ListType && !$atom instanceof KeyedArrayType && !$atom instanceof MixedType) {
                return true;
            }
        }

        return false;
    }
}
