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
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\NodeKind;

final class InvalidDate implements Plugin, NodeAnalysisHook
{
    public const CODE = 'invalid-date';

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

        $type = $context->analysis->getExpressionType($date);
        if (null === $type) {
            return;
        }

        foreach ($type->atomicTypes as $atom) {
            $value = Type::fromAtomic($atom)->getLiteralString();
            if (null === $value || !self::rejected($value)) {
                return;
            }
        }

        $context->report(Level::Error, self::CODE, Issue::new(sprintf('%s rejects this date and time.', $class->name), $date->span));
    }

    private static function rejected(string $value): bool
    {
        try {
            new \DateTimeImmutable($value);

            return false;
        } catch (\DateMalformedStringException) {
            $details = \DateTimeImmutable::getLastErrors();
            if (false === $details || 1 !== $details['error_count'] || 0 !== $details['warning_count']) {
                return true;
            }

            $offset = array_key_first($details['errors']);

            return null === $offset || 'The timezone could not be found in the database' !== $details['errors'][$offset] || 1 !== preg_match('~\G[A-Za-z]+(?:/[A-Za-z][A-Za-z0-9_+-]*)+(?=\s|$)~', $value, offset: $offset);
        }
    }
}
