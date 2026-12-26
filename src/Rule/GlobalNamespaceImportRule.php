<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Imports\AbstractImportRule;
use Sanis\MagoSymfony\Imports\Buffer;
use Sanis\MagoSymfony\Imports\GlobalImports;
use Sanis\MagoSymfony\Imports\Import;
use Sanis\MagoSymfony\Imports\Imports;
use Sanis\MagoSymfony\Imports\Token;
use Sanis\MagoSymfony\Imports\Usages;
use Sanis\MagoSymfony\PhpDoc\AnnotationTypes;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;

/**
 * PHP-CS-Fixer `global_namespace_import` with Symfony's options, which import
 * nothing: a name imported from the global namespace is written with a leading
 * backslash instead. `no_unused_imports` then removes the import.
 *
 * Ported from `GlobalNamespaceImportFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class GlobalNamespaceImportRule extends AbstractImportRule
{
    protected function fixerName(): string
    {
        return 'global_namespace_import';
    }

    protected function name(): string
    {
        return 'Global namespace import';
    }

    protected function message(): string
    {
        return 'Write the global name with a leading backslash instead of importing it.';
    }

    protected function issues(Buffer $tokens): iterable
    {
        if (!GlobalImports::apply($tokens)) {
            return;
        }

        // Every name can be changed on its own.
        $global = [Import::CLASSLIKE => [], Import::FUNCTION => [], Import::CONSTANT => []];
        foreach (Imports::declarations($tokens) as $import) {
            $name = ltrim($import->fullName, '\\');
            if (!$import->aliased && GlobalImports::isGlobal($name)) {
                $global[$import->type][Import::CONSTANT === $import->type ? $name : strtolower($name)] = true;
            }
        }

        $calls = GlobalFunctionCalls::of($tokens->code);
        $called = [];
        foreach ($calls->all() as $call) {
            $called[$calls->tokens->all[$call->name]->pos] = true;
        }

        $usages = new Usages($tokens);
        for ($index = 0; $index < $tokens->count(); ++$index) {
            if ($tokens->is($index, T_USE) && $tokens->hasRole($index, 'import')) {
                $index = $tokens->nextOf($index, ';', T_CLOSE_TAG) ?? $index;

                continue;
            }

            if ($tokens->is($index, T_DOC_COMMENT)) {
                $this->qualifyDocBlock($tokens, $index, $global[Import::CLASSLIKE]);

                continue;
            }

            if (!$tokens->is($index, T_STRING) || $tokens->is($tokens->previous($index), T_NS_SEPARATOR)) {
                continue;
            }

            $name = $tokens->text($index);
            $lower = strtolower($name);
            if (
                isset($global[Import::CONSTANT][$name])
                && $usages->isConstant($index)
                || isset($global[Import::FUNCTION][$lower])
                && isset($called[$tokens->at($index)->pos])
                || isset($global[Import::CLASSLIKE][$lower])
                && $usages->isClassy($index)
            ) {
                $tokens->insert($index, new Token(T_NS_SEPARATOR, '\\'));
                ++$index;
            }
        }

        foreach ($tokens->edits() as $edit) {
            yield [$edit];
        }
    }

    /** @param array<string, true> $classes */
    private function qualifyDocBlock(Buffer $tokens, int $index, array $classes): void
    {
        if ([] === $classes) {
            return;
        }

        $doc = new DocBlock($tokens->text($index));
        foreach (AnnotationTypes::annotations($doc) as $annotation) {
            $types = $annotation->getTypesContent();
            if (null === $types) {
                continue;
            }

            $qualified = (string) preg_replace_callback(
                '/(?:\'(?:\\\\.|[^\'\\\\])*\'|"(?:\\\\.|[^"\\\\])*")(*SKIP)(*F)|(?<!::)(?<![\\\\\w$-])[\\\\\w-]++(?!\??:)/',
                static fn (array $match): string => isset($classes[strtolower($match[0])]) ? '\\'.$match[0] : $match[0],
                $types,
            );
            if ($qualified !== $types) {
                AnnotationTypes::write($doc, $annotation, $qualified);
            }
        }

        if ($doc->getContent() !== $tokens->text($index)) {
            $tokens->set($index, $doc->getContent());
        }
    }
}
