<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Analysis;

use Mago\Sdk\Analyzer\FileAnalysisRequirement;
use Mago\Sdk\Analyzer\NodeAnalysisContext;
use Mago\Sdk\Analyzer\NodeAnalysisHook;
use Mago\Sdk\Analyzer\Plugin;
use Mago\Sdk\Analyzer\PluginDefinition;
use Mago\Sdk\Analyzer\PluginRegistry;
use Mago\Sdk\Analyzer\Type\SimpleAtomicType;
use Mago\Sdk\Analyzer\Type\SimpleAtomicTypeKind;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\NodeKind;

final class UnusedResult implements Plugin, NodeAnalysisHook
{
    public const CODE = 'unused-result';

    // Selected by hand from the PHP manual, checking discarded calls with
    // PHPStan and leaving ordinary pure calls to Mago's unused-statement.
    private const REPLACEMENTS = ['str_replace', 'str_ireplace'];
    private const ARRAYS = ['array_map', 'array_filter', 'array_reduce', 'array_any', 'array_all', 'array_find', 'array_find_key'];

    private const UNARY = [
        'strtolower',
        'strtoupper',
        'ucfirst',
        'lcfirst',
        'strlen',
        'strrev',
        'is_array',
        'is_bool',
        'is_float',
        'is_int',
        'is_null',
        'is_numeric',
        'is_object',
        'is_scalar',
        'is_string',
        'array_values',
        'array_key_first',
        'array_key_last',
    ];
    private const BINARY = ['strcmp', 'strcasecmp', 'str_contains', 'str_starts_with', 'str_ends_with'];
    private const OPTIONAL_SECOND = ['trim', 'ltrim', 'rtrim', 'ucwords', 'array_reverse', 'array_keys'];
    private const VARIADIC = ['min', 'max', 'array_merge'];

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
        return [FileAnalysisRequirement::TargetSubtree, FileAnalysisRequirement::SourceText];
    }

    public function analyze(NodeAnalysisContext $context): void
    {
        $source = $context->source;
        $expression = $source->getChildren($context->node)[0];
        $node = $source->getFirstDescendant($expression, NodeKind::FunctionCall);
        if (null === $node || $node->span->length() !== $expression->span->length()) {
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

        $atom = $type->atomicTypes[0];
        if ($atom instanceof SimpleAtomicType && SimpleAtomicTypeKind::Null === $atom->kind) {
            return in_array($call->name, ['array_map', 'array_filter'], true);
        }

        $arity = match ($call->name) {
            'array_map' => count($arguments) - 1,
            'array_filter' => isset($arguments[2]) || isset($arguments['mode']) ? null : 1,
            default => 2,
        };

        if (null === $arity || $arity < 1) {
            return false;
        }

        $functions = match ($arity) {
            1 => [...self::UNARY, ...self::OPTIONAL_SECOND, ...self::VARIADIC],
            2 => [...self::BINARY, ...self::OPTIONAL_SECOND, ...self::VARIADIC],
            3 => ['array_keys', ...self::VARIADIC],
            default => self::VARIADIC,
        };
        $name = $type->getLiteralString();
        if (null !== $name) {
            // Unlike first-class callables, string callbacks ignore imports.
            if (str_starts_with($name, '\\')) {
                $name = substr($name, 1);
            }

            return in_array(strtolower($name), $functions, true);
        }

        $source = $context->source;
        $partial = $source->getFirstDescendant($callback, NodeKind::FunctionPartialApplication);
        if (null === $partial || $partial->span->length() !== $callback->span->length()) {
            return false;
        }

        [$callee, $list] = $source->getChildren($partial);
        $parts = $source->getChildren($list);

        return 1 === count($parts) && NodeKind::VariadicPlaceholderArgument === $source->getChildren($parts[0])[0]->kind && null !== BuiltinCall::name($context, $callee, $functions);
    }
}
