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

final class InvalidDate implements Plugin, NodeAnalysisHook
{
    public function getDefinition(): PluginDefinition
    {
        return new PluginDefinition('symfony-dates', 'Invalid date text', 'Report constant dates rejected by DateTime or DateTimeImmutable.', defaultEnabled: false);
    }

    public function register(PluginRegistry $registry): void
    {
        $registry->registerNodeAnalysisHook($this);
    }

    public function getTargets(): array
    {
        return [NodeKind::Instantiation];
    }

    public function getRequirements(): array
    {
        return [FileAnalysisRequirement::TargetSubtree, FileAnalysisRequirement::SourceText];
    }

    public function analyze(NodeAnalysisContext $context): void
    {
        $source = $context->source;
        $children = $source->getChildren($context->node);
        if (!isset($children[2]) || NodeKind::ArgumentList !== $children[2]->kind) {
            return;
        }

        $class = $source->getResolvedName($children[1]);
        if (null === $class || $class->span->end !== $children[1]->span->end || !in_array(strtolower($class->name), ['datetime', 'datetimeimmutable'], true)) {
            return;
        }

        $arguments = BuiltinCall::arguments($source, $children[2]);
        $date = $arguments['datetime'] ?? $arguments[0] ?? null;
        if (null === $date) {
            return;
        }

        $value = $context->analysis->getExpressionType($date)?->getLiteralString();
        // Stay within numeric absolute forms, independent of the current
        // date, timezone database and relative-date grammar.
        if (null === $value || 1 !== preg_match('/^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}(?::\d{2})?)?$/D', $value)) {
            return;
        }

        // The constructors normalize some dates (e.g. February 30) with
        // a warning. Only a parse error prevents construction.
        if (date_parse($value)['error_count'] > 0) {
            $context->report(Level::Error, 'invalid-date', Issue::new(sprintf('%s rejects this date and time.', $class->name), $date->span));
        }
    }
}
