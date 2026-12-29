<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Analysis;

use Mago\Sdk\Analyzer\Metadata\MetadataFlags;
use Mago\Sdk\Analyzer\NodeAnalysisContext;
use Mago\Sdk\Analyzer\Type;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;

/** A direct call with a known argument order, keyed by position or PHP parameter name. */
final readonly class BuiltinCall
{
    /** @param array<int|string, Node> $arguments */
    private function __construct(
        public string $name,
        public array $arguments,
    ) {
    }

    /** @param list<string> $functions */
    public static function among(NodeAnalysisContext $context, Node $call, array $functions): ?self
    {
        $source = $context->source;
        [$callee, $list] = $source->getChildren($call);
        $name = self::name($context, $callee, $functions);
        if (null === $name) {
            return null;
        }

        $arguments = self::arguments($source, $list);

        return null === $arguments ? null : new self($name, $arguments);
    }

    /** @return array<int|string, Node>|null */
    public static function arguments(SourceFile $source, Node $list): ?array
    {
        $arguments = [];
        foreach ($source->getChildren($list) as $index => $argument) {
            $inner = $source->getChildren($argument)[0];
            $parts = $source->getChildren($inner);
            if (NodeKind::NamedArgument === $inner->kind) {
                $arguments[$source->getText($parts[0])] = $parts[1];
            } elseif ($inner->span->start === $parts[0]->span->start) {
                $arguments[$index] = $parts[0];
            } else {
                // An unpack can supply positional or named arguments.
                return null;
            }
        }

        return $arguments;
    }

    /** Mago supplies function argument types in source order, even for named arguments. */
    public function type(NodeAnalysisContext $context, int $position, string $name): ?Type
    {
        $argument = $this->arguments[$name] ?? $this->arguments[$position] ?? null;
        $index = array_search($argument, array_values($this->arguments), true);

        return false === $index ? null : $context->argumentTypes[$index] ?? null;
    }

    /** @param list<string> $functions */
    public static function name(NodeAnalysisContext $context, Node $callee, array $functions): ?string
    {
        $source = $context->source;
        $resolved = $source->getResolvedName($callee);
        if (null === $resolved || $resolved->span->end !== $callee->span->end) {
            return null;
        }

        $name = strtolower($resolved->name);
        $separator = strrpos($name, '\\');
        $short = false === $separator ? $name : substr($name, $separator + 1);
        if (!in_array($short, $functions, true)) {
            return null;
        }

        // Only an unqualified, unimported name can fall back to the global
        // function. Its namespaced counterpart may be in another file.
        if (false !== $separator && ($resolved->imported || str_contains($source->getText($callee), '\\') || $context->codebase->functionExists($name))) {
            return null;
        }

        if (!$context->codebase->getFunction($short)?->flags->contains(MetadataFlags::BUILTIN)) {
            return null;
        }

        return $short;
    }
}
