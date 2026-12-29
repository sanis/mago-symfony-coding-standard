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
use Mago\Sdk\Analyzer\Type\AtomicType;
use Mago\Sdk\Analyzer\Type\KeyedArrayType;
use Mago\Sdk\Analyzer\Type\ListElement;
use Mago\Sdk\Analyzer\Type\ListType;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\NodeKind;

final class InvalidRegex implements Plugin, NodeAnalysisHook
{
    public const CODE = 'invalid-pattern';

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
        if (null === $type) {
            return;
        }

        foreach ($type->atomicTypes as $atom) {
            $entries = self::invalidEntries($call->name, $atom);
            if ([] === $entries) {
                return;
            }
        }

        foreach (1 === count($type->atomicTypes) ? $entries : [null] as $index) {
            $where = null === $index ? '' : sprintf(' at array entry %d', $index + 1);
            $context->report(Level::Error, self::CODE, Issue::new(sprintf('The pattern%s passed to %s() does not compile.', $where, $call->name), $pattern->span));
        }
    }

    /** @return list<int|null> */
    private static function invalidEntries(string $function, AtomicType $atom): array
    {
        $entries = [];
        if ('preg_replace_callback_array' === $function) {
            if ($atom instanceof KeyedArrayType) {
                foreach ($atom->knownItems ?? [] as $item) {
                    if (!$item->optional && ArrayKeyKind::String === $item->key->kind && self::invalid(Type::literalString((string) $item->key->value))) {
                        $entries[] = null;
                    }
                }
            }
        } elseif (in_array($function, self::MULTIPLE, true) && ($atom instanceof ListType || $atom instanceof KeyedArrayType)) {
            $items = $atom instanceof ListType ? $atom->knownElements : $atom->knownItems;
            foreach ($items ?? [] as $item) {
                if (!$item->optional && self::invalid($item->type)) {
                    $entries[] = $item instanceof ListElement ? $item->index : null;
                }
            }
        } elseif (self::invalid(Type::fromAtomic($atom))) {
            $entries[] = null;
        }

        return $entries;
    }

    private static function invalid(Type $type): bool
    {
        foreach ($type->atomicTypes as $atom) {
            $value = Type::fromAtomic($atom)->getLiteralString();
            // PHP compiles before iterating. No input, even the empty string,
            // is ever matched. Keep PCRE warnings off the worker's channel.
            if (null === $value || false !== @preg_grep($value, [])) {
                return false;
            }
        }

        return true;
    }
}
