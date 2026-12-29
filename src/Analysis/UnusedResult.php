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
    private const OPTIONAL_SECOND = ['trim', 'ltrim', 'rtrim', 'array_reverse', 'array_keys'];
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

        $functions = match ($arity) {
            1 => [...self::UNARY, ...self::OPTIONAL_SECOND, ...self::VARIADIC],
            2 => [...self::BINARY, ...self::OPTIONAL_SECOND, ...self::VARIADIC],
            3 => ['array_keys', ...self::VARIADIC],
            default => self::VARIADIC,
        };
        $delimitersSince = $version->isAtLeast(PHPVersion::fromParts(5, 5)) ? PHPVersion::fromParts(5, 5, 16) : PHPVersion::fromParts(5, 4, 32);
        if (1 === $arity || (2 === $arity && $version->isAtLeast($delimitersSince))) {
            $functions[] = 'ucwords';
        }

        $name = $type->getLiteralString();
        if (null !== $name) {
            // Unlike first-class callables, string callbacks ignore imports.
            if (str_starts_with($name, '\\') && $version->isAtLeast(PHPVersion::fromParts(5, 3))) {
                $name = substr($name, 1);
            }

            $name = strtolower($name);

            return in_array($name, $functions, true) && BuiltinCall::isBuiltin($context, $name);
        }

        $source = $context->source;
        $partial = self::unwrap($source, $callback);
        if (NodeKind::FunctionPartialApplication !== $partial->kind || !$version->isAtLeast(PHPVersion::fromParts(8, 1))) {
            return false;
        }

        [$callee, $list] = $source->getChildren($partial);
        $parts = $source->getChildren($list);

        return 1 === count($parts) && NodeKind::VariadicPlaceholderArgument === $source->getChildren($parts[0])[0]->kind && null !== BuiltinCall::name($context, $callee, $functions);
    }
}
