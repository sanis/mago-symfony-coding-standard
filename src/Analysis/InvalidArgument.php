<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Analysis;

use Mago\Sdk\Analyzer\FileAnalysisRequirement;
use Mago\Sdk\Analyzer\NodeAnalysisContext;
use Mago\Sdk\Analyzer\NodeAnalysisHook;
use Mago\Sdk\Analyzer\Plugin;
use Mago\Sdk\Analyzer\PluginDefinition;
use Mago\Sdk\Analyzer\PluginRegistry;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\NodeKind;

final class InvalidArgument implements Plugin, NodeAnalysisHook
{
    public const CODE = 'invalid-argument';

    private const THROWS_SINCE = ['explode' => 8, 'chunk_split' => 8, 'random_bytes' => 7, 'random_int' => 7];

    public function getDefinition(): PluginDefinition
    {
        return new PluginDefinition('symfony-arguments', 'Invalid constant arguments', 'Report built-in calls guaranteed to throw for known argument values.', defaultEnabled: false);
    }

    public function register(PluginRegistry $registry): void
    {
        $registry->registerNodeAnalysisHook($this);
    }

    public function getTargets(): array
    {
        return [NodeKind::FunctionCall];
    }

    public function getRequirements(): array
    {
        return [FileAnalysisRequirement::TargetSubtree, FileAnalysisRequirement::SourceText, FileAnalysisRequirement::ArgumentTypes];
    }

    public function analyze(NodeAnalysisContext $context): void
    {
        $call = BuiltinCall::among($context, $context->node, array_keys(self::THROWS_SINCE));
        $major = $context->phpVersion->major();
        if (null === $call || $major < self::THROWS_SINCE[$call->name]) {
            return;
        }

        // PHP manual, Errors/Exceptions for each function. Never execute
        // the call, and only compare values known exactly.
        $problem = match ($call->name) {
            'explode' => '' === $call->type($context, 0, 'separator')?->getLiteralString() ? 'the separator is empty' : null,
            'chunk_split', 'random_bytes' => ($call->type($context, 'chunk_split' === $call->name ? 1 : 0, 'length')?->getLiteralInt() ?? 1) < 1 ? 'the length is less than one' : null,
            'random_int' => self::reversedBounds($context, $call) ? 'the minimum exceeds the maximum' : null,
            default => null,
        };

        if (null !== $problem) {
            $context->report(Level::Error, self::CODE, Issue::new(sprintf('%s() throws %s because %s.', $call->name, $major < 8 ? 'Error' : 'ValueError', $problem), $context->node->span));
        }
    }

    private static function reversedBounds(NodeAnalysisContext $context, BuiltinCall $call): bool
    {
        $min = $call->type($context, 0, 'min')?->getLiteralInt();
        $max = $call->type($context, 1, 'max')?->getLiteralInt();

        return null !== $min && null !== $max && $min > $max;
    }
}
