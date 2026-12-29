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
use Mago\Sdk\Analyzer\Type\ArrayKeyKind;
use Mago\Sdk\Analyzer\Type\KeyedArrayType;
use Mago\Sdk\Analyzer\Type\ListType;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\NodeKind;

final class InvalidRegex implements Plugin, NodeAnalysisHook
{
    private const SINGLE = ['preg_match', 'preg_match_all', 'preg_split', 'preg_grep'];
    private const MULTIPLE = ['preg_replace', 'preg_filter', 'preg_replace_callback'];

    public function getDefinition(): PluginDefinition
    {
        return new PluginDefinition('symfony-regex', 'Invalid regular expression', 'Report constant preg patterns that fail to compile.', defaultEnabled: false);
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
        $call = BuiltinCall::among($context, $context->node, [...self::SINGLE, ...self::MULTIPLE, 'preg_replace_callback_array']);
        $pattern = $call?->arguments['pattern'] ?? $call?->arguments[0] ?? null;
        if (null === $call || null === $pattern) {
            return;
        }

        $type = $call->type($context, 0, 'pattern');
        if (null === $type || 1 !== count($type->atomicTypes)) {
            return;
        }

        foreach (self::patterns($call->name, $type) as $key => $value) {
            // PHP compiles before iterating. No input, even the empty string,
            // is ever matched. Keep PCRE warnings off the worker's channel.
            if (null !== $value && false === @preg_grep($value, [])) {
                $where = null === $key ? '' : sprintf(' at array entry %d', $key + 1);
                $context->report(Level::Error, 'invalid-pattern', Issue::new(sprintf('The pattern%s passed to %s() does not compile.', $where, $call->name), $pattern->span));
            }
        }
    }

    /** @return \Generator<int|null, string|null> */
    private static function patterns(string $function, Type $type): \Generator
    {
        $atom = $type->atomicTypes[0];
        if ('preg_replace_callback_array' === $function) {
            if ($atom instanceof KeyedArrayType) {
                foreach ($atom->knownItems ?? [] as $index => $item) {
                    if (!$item->optional && ArrayKeyKind::String === $item->key->kind) {
                        yield $index => (string) $item->key->value;
                    }
                }
            }
        } elseif (in_array($function, self::MULTIPLE, true) && ($atom instanceof ListType || $atom instanceof KeyedArrayType)) {
            $items = $atom instanceof ListType ? $atom->knownElements : $atom->knownItems;
            foreach ($items ?? [] as $index => $item) {
                if (!$item->optional) {
                    yield $index => $item->type->getLiteralString();
                }
            }
        } else {
            yield null => $type->getLiteralString();
        }
    }
}
