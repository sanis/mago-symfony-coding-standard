<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Analysis;

use Mago\Sdk\Analyzer\FileAnalysisRequirement;
use Mago\Sdk\Analyzer\Metadata\ClassLikeMetadata;
use Mago\Sdk\Analyzer\Metadata\MetadataFlags;
use Mago\Sdk\Analyzer\NodeAnalysisContext;
use Mago\Sdk\Analyzer\NodeAnalysisHook;
use Mago\Sdk\Analyzer\Plugin;
use Mago\Sdk\Analyzer\PluginDefinition;
use Mago\Sdk\Analyzer\PluginRegistry;
use Mago\Sdk\PHPVersion;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\NodeKind;

final class CoveredCatch implements Plugin, NodeAnalysisHook
{
    public const CODE = 'already-caught';

    public function getDefinition(): PluginDefinition
    {
        return new PluginDefinition('symfony-catches', 'Unreachable catch clause', 'Report catch clauses covered by earlier catches in the same try.', defaultEnabled: false);
    }

    public function register(PluginRegistry $registry): void
    {
        $registry->registerNodeAnalysisHook($this);
    }

    public function getTargets(): array
    {
        return [NodeKind::Try];
    }

    public function getRequirements(): array
    {
        return [FileAnalysisRequirement::TargetSubtree];
    }

    public function analyze(NodeAnalysisContext $context): void
    {
        $source = $context->source;
        $caught = [];
        foreach ($source->getChildren($context->node) as $clause) {
            if (NodeKind::TryCatchClause !== $clause->kind) {
                continue;
            }

            $hint = $source->getFirstDescendant($clause, NodeKind::Hint);
            if (null === $hint) {
                continue;
            }

            $identifiers = $source->getDescendants($hint, NodeKind::Identifier);
            $names = [];
            foreach ($identifiers as $identifier) {
                $resolved = $source->getResolvedName($identifier);
                if (null !== $resolved) {
                    $names[] = $resolved->name;
                }
            }

            $covered = [] !== $names && count($names) === count($identifiers);
            $current = [];
            foreach ($context->codebase->getMultipleClassLikes($names) as $class) {
                if (null === $class || $class->hasIncompleteHierarchy() || !self::available($class, $context->phpVersion)) {
                    $covered = false;

                    continue;
                }

                $current[] = $class->name;
                if ([] === array_intersect($caught, ['throwable', $class->name, ...$class->parentClasses, ...$class->parentInterfaces])) {
                    $covered = false;
                }
            }

            if ($covered) {
                $context->report(Level::Warning, self::CODE, Issue::new('Earlier catch clauses already handle every type in this catch.', $hint->span));
            }

            // Alternatives in one union never shadow one another.
            $caught = [...$caught, ...$current];
        }
    }

    private static function available(ClassLikeMetadata $class, PHPVersion $version): bool
    {
        if (!$class->flags->contains(MetadataFlags::BUILTIN)) {
            return !in_array($class->name, ['throwable', 'stringable', 'compileerror'], true);
        }

        if ($version->major() < 7 && ('error' === $class->name || in_array('error', $class->parentClasses, true))) {
            return false;
        }

        if ([] !== $class->availableVersions) {
            foreach ($class->availableVersions as $range) {
                if ((null === $range->minimum || $version->isAtLeast($range->minimum)) && (null === $range->maximum || $range->maximum->isAtLeast($version))) {
                    return true;
                }
            }

            return false;
        }

        return match ($class->name) {
            'throwable' => $version->major() >= 7,
            'argumentcounterror' => $version->isAtLeast(PHPVersion::fromParts(7, 1)),
            'compileerror', 'jsonexception' => $version->isAtLeast(PHPVersion::fromParts(7, 3)),
            'stringable' => $version->major() >= 8,
            default => true,
        };
    }
}
