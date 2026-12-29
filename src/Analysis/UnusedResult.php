<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Analysis;

use Mago\Sdk\Analyzer\FileAnalysisRequirement;
use Mago\Sdk\Analyzer\Metadata\FunctionLikeMetadata;
use Mago\Sdk\Analyzer\NodeAnalysisContext;
use Mago\Sdk\Analyzer\NodeAnalysisHook;
use Mago\Sdk\Analyzer\Plugin;
use Mago\Sdk\Analyzer\PluginDefinition;
use Mago\Sdk\Analyzer\PluginRegistry;
use Mago\Sdk\Analyzer\Type;
use Mago\Sdk\Analyzer\Type\CallableSignature;
use Mago\Sdk\Analyzer\Type\CallableType;
use Mago\Sdk\Analyzer\Type\GenericParameterType;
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
                if (!$atom instanceof CallableType || null === $atom->signature) {
                    return false;
                }

                $result = SimpleCallback::result($context, $callable, $atom->signature, $arity);
                if (null === $result || ('array_reduce' === $call->name && $context->types->canBeIdentical($result, Type::object()))) {
                    return false;
                }

                return self::safeInputs($context, $call, $callback, $atom->signature);
            }

            $name = self::firstClassName($context, $callable);
        }

        $function = null === $name ? null : CallbackBuiltin::signature($context, $name, $arity);

        return null !== $function && self::safeInputs($context, $call, $callback, $function);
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
    private static function safeInputs(NodeAnalysisContext $context, BuiltinCall $call, Node $callback, CallableSignature|FunctionLikeMetadata $signature): bool
    {
        $reduce = 'array_reduce' === $call->name;
        $compares =
            $signature instanceof FunctionLikeMetadata
            && match ($signature->name) {
                'min', 'max' => true,
                'array_keys' => self::looseSearch($context, $call),
                default => false,
            };
        $index = 0;
        foreach ($call->arguments as $key => $argument) {
            if ($callback === $argument) {
                continue;
            }

            $initial = $reduce && (2 === $key || 'initial' === $key);
            $position = $reduce ? ($initial ? 0 : 1) : $index++;
            if ($signature instanceof CallableSignature) {
                $expected = $signature->parameters[$position]->type ?? Type::mixed();
            } elseif ($compares) {
                $expected = null;
            } else {
                $expected = CallbackBuiltin::parameterType($signature, $position);
            }

            $type = $context->analysis->getExpressionType($argument);
            if (null !== $type && self::unsafeObject($context, $type, $expected, !$initial)) {
                return false;
            }
        }

        return true;
    }

    private static function looseSearch(NodeAnalysisContext $context, BuiltinCall $call): bool
    {
        if ('array_map' !== $call->name) {
            return 'array_filter' !== $call->name;
        }

        if (count($call->arguments) < 3) {
            return false;
        }

        if (!isset($call->arguments[1], $call->arguments[3])) {
            return true;
        }

        $strict = $context->analysis->getExpressionType($call->arguments[3]);
        if (null === $strict || !$context->types->isContainedBy($strict, Type::array(Type::union(Type::int(), Type::string()), Type::true()))) {
            return true;
        }

        $arrays = self::arraySize($context->analysis->getExpressionType($call->arguments[1]));

        return null === $arrays || (self::arraySize($strict) ?? 0) < $arrays;
    }

    private static function arraySize(?Type $type): ?int
    {
        if (null === $type || 1 !== count($type->atomicTypes)) {
            return null;
        }

        $array = $type->atomicTypes[0];
        if ($array instanceof ListType) {
            return $array->knownCount;
        }

        if (!$array instanceof KeyedArrayType || null !== $array->valueType || null === $array->knownItems) {
            return null;
        }

        foreach ($array->knownItems as $item) {
            if ($item->optional) {
                return null;
            }
        }

        return count($array->knownItems);
    }

    private static function unsafeObject(NodeAnalysisContext $context, Type $type, ?Type $expected, bool $elements, Type ...$parents): bool
    {
        if (in_array($type, $parents, true)) {
            return false;
        }

        $parents[] = $type;
        foreach ($type->atomicTypes as $atom) {
            if ($atom instanceof GenericParameterType && ($elements || [] === ($atom->intersections ?? []))) {
                if (self::unsafeObject($context, $atom->constraint, $expected, $elements, ...$parents)) {
                    return true;
                }
            } elseif ($atom instanceof ListType || $atom instanceof KeyedArrayType) {
                if (!$elements && null !== $expected) {
                    continue;
                }

                $values = $atom instanceof ListType ? $atom->elementType : $atom->valueType;
                if (null !== $values && self::unsafeObject($context, $values, $expected, false, ...$parents)) {
                    return true;
                }

                foreach (($atom instanceof ListType ? $atom->knownElements : $atom->knownItems) ?? [] as $item) {
                    if (self::unsafeObject($context, $item->type, $expected, false, ...$parents)) {
                        return true;
                    }
                }
            } elseif (!$elements && !$atom instanceof ScalarType && !$atom instanceof SimpleAtomicType && !$atom instanceof MixedType) {
                if (null === $expected || !$context->types->isContainedBy(Type::fromAtomic($atom), $expected)) {
                    return true;
                }
            }
        }

        return false;
    }
}
