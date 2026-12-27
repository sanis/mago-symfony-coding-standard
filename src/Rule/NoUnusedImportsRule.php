<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Imports\AbstractImportRule;
use Sanis\MagoSymfony\Imports\Buffer;
use Sanis\MagoSymfony\Imports\Import;
use Sanis\MagoSymfony\Imports\Imports;
use Sanis\MagoSymfony\Imports\NamespaceScope;
use Sanis\MagoSymfony\Imports\Usages;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Rewrite\Token;

/**
 * PHP-CS-Fixer `no_unused_imports`: removes imports nothing uses, and those of
 * names from the current namespace.
 *
 * Ported from `NoUnusedImportsFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoUnusedImportsRule extends AbstractImportRule
{
    protected function fixerName(): string
    {
        return 'no_unused_imports';
    }

    protected function name(): string
    {
        return 'No unused imports';
    }

    protected function message(): string
    {
        return 'Remove the unused import.';
    }

    protected function keptImports(Buffer $tokens): array
    {
        return array_values(array_diff_key(Imports::declarations($tokens), $this->unneeded($tokens)));
    }

    protected function apply(Buffer $tokens): void
    {
        foreach ($this->unneeded($tokens) as [$import, $unusedAndOwn]) {
            $this->remove($tokens, $import);

            if ($unusedAndOwn && !$import->multi) {
                $this->removeEmptyLine($tokens, $import);
            }
        }
    }

    /** @return array<int, array{Import, bool}> the imports to remove and whether for both reasons, by their number, in the order of removal */
    private function unneeded(Buffer $tokens): array
    {
        $imports = Imports::declarations($tokens);
        if ([] === $imports) {
            return [];
        }

        $unneeded = [];
        $usages = new Usages($tokens);
        $namespaces = Imports::namespaces($tokens);
        foreach ($namespaces as $namespace) {
            $own = [];
            $ranges = [];
            foreach ($imports as $number => $import) {
                if ($import->start >= $namespace->start && $import->end <= $namespace->end) {
                    $own[$number] = $import;
                    $ranges[$import->start] = $import->end;
                }
            }

            foreach ($own as $number => $import) {
                if (!$this->isUsed($tokens, $usages, $namespace, $import, $ranges)) {
                    $unneeded[$number] = [$import, false];
                }
            }

            foreach ($own as $number => $import) {
                $name = ltrim($import->fullName, '\\');
                if (!$import->aliased && str_starts_with($name, $namespace->name.'\\') && !str_contains(substr($name, strlen($namespace->name) + 1), '\\')) {
                    $unneeded[$number] = [$import, isset($unneeded[$number])];
                }
            }
        }

        return $unneeded;
    }

    /** @param array<int, int> $ranges the import statements, by their first token */
    private function isUsed(Buffer $tokens, Usages $usages, NamespaceScope $namespace, Import $import, array $ranges): bool
    {
        $inAttribute = 0;
        for ($index = $namespace->start; $index <= $namespace->end && $index < $tokens->count(); ++$index) {
            if ($tokens->is($index, T_ATTRIBUTE)) {
                $inAttribute = $tokens->blockEnd($index);

                continue;
            }

            if (isset($ranges[$index])) {
                $index = $ranges[$index];

                continue;
            }

            if ($tokens->is($index, T_STRING)) {
                if (0 !== strcasecmp($import->shortName, $tokens->text($index))) {
                    continue;
                }

                $previous = $tokens->previous($index);
                if ($tokens->is($previous, T_NAMESPACE)) {
                    $index = $tokens->nextOf($index, ';', '{', T_CLOSE_TAG) ?? $index;

                    continue;
                }

                if ($tokens->is($previous, T_NS_SEPARATOR, T_FUNCTION, T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)) {
                    continue;
                }

                $next = $tokens->next($index);
                if ($tokens->is($previous, T_CONST) && $tokens->is($next, '=')) {
                    continue;
                }

                if ($index < $inAttribute) {
                    return true;
                }

                if ($usages->isGotoLabel($next)) {
                    continue;
                }

                $type = match (true) {
                    $usages->isConstant($index) => Import::CONSTANT,
                    $tokens->is($next, '(') && !$tokens->is($previous, T_NEW, T_ATTRIBUTE) => Import::FUNCTION,
                    default => Import::CLASSLIKE,
                };
                if ($import->type === $type) {
                    return true;
                }
            } elseif (
                $tokens->isComment($index)
                && Preg::match('/(?<![[:alnum:]\$_])(?<!\\\\)'.$import->shortName.'(?![[:alnum:]_])/i', $tokens->text($index))
            ) {
                return true;
            }
        }

        return false;
    }

    private function remove(Buffer $tokens, Import $import, bool $completely = false): void
    {
        $chunk = $import->multi && !$completely;
        $start = $chunk ? (int) $import->chunkStart : $import->start;
        $end = $chunk ? (int) $import->chunkEnd : $import->end;

        for ($index = $import->multi || $completely ? $end : $end - 1; $index >= $start; --$index) {
            if ($tokens->isComment($index)) {
                continue;
            }

            if (!$tokens->isWhitespace($index) || !str_contains($tokens->text($index), "\n")) {
                $tokens->clear($index);

                continue;
            }

            // The line break stays after a comment.
            $previous = (int) $tokens->previousNonWhitespace($index);
            if ($tokens->isComment($previous)) {
                $content = $tokens->text($index);
                $tokens->set($index, (string) substr($content, (int) strrpos($content, "\n")), T_WHITESPACE);
            } else {
                $tokens->clearAndMergeWhitespace($index);
            }
        }

        if ($chunk) {
            $this->tidyAfterChunk($tokens, $import);

            return;
        }

        if (';' === $tokens->text($import->end)) {
            $tokens->clear($import->end);
        }

        $this->tidyLines($tokens, $import);
    }

    private function removeEmptyLine(Buffer $tokens, Import $import): void
    {
        $next = $tokens->nonEmptySibling($import->end, 1);
        if (null !== $next && $tokens->isWhitespace($next) && substr_count($tokens->text($next), "\n") > 1) {
            $this->tidyLines($tokens, $import);
        }
    }

    /** Removes the empty line a removed statement leaves. */
    private function tidyLines(Buffer $tokens, Import $import): void
    {
        $previous = $import->start - 1;
        if ($tokens->isWhitespace($previous)) {
            $tokens->ensureWhitespace($previous, rtrim($tokens->text($previous), " \t"));
        }

        if (($import->end + 1) >= $tokens->count()) {
            return;
        }

        $next = $tokens->nonEmptySibling($import->end, 1);
        if (null === $next) {
            return;
        }

        if ($tokens->isWhitespace($next)) {
            $tokens->ensureWhitespace($next, (string) preg_replace("#^\r\n|^\n#", '', ltrim($tokens->text($next), " \t"), 1));
        }

        if ($tokens->isWhitespace($previous) && $tokens->isWhitespace($next)) {
            $tokens->ensureWhitespace($next, $tokens->text($previous).$tokens->text($next));
            $tokens->clear($previous);
        }
    }

    /** Removes the comma of a removed name, and what is left empty. */
    private function tidyAfterChunk(Buffer $tokens, Import $import): void
    {
        $before = (int) $tokens->previous((int) $import->chunkStart);
        $after = (int) $tokens->next((int) $import->chunkEnd);
        $merge = $this->scanLine($tokens, $after, -1)[1] || $this->scanLine($tokens, $after, 1)[1];
        $comma = match (true) {
            ',' === $tokens->text($after) => $after,
            ',' === $tokens->text($before) => $before,
            default => null,
        };
        if (null !== $comma) {
            if ($merge) {
                $tokens->clearAndMergeWhitespace($comma);
            } else {
                $tokens->clear($comma);
            }
        }

        for ($index = $before; $index <= $after; ++$index) {
            if ($tokens->isEmpty($index) || !$tokens->isWhitespace($index, ' ')) {
                continue;
            }

            $next = $tokens->next($index);
            if ($tokens->is($next, ',', ';') || $tokens->hasRole($next, 'group-close')) {
                $tokens->clear($index);
            } else {
                $tokens->set($index, ' ', T_WHITESPACE);
            }

            if ($tokens->hasRole($tokens->previous($index), 'group-open')) {
                $tokens->clear($index);
            }
        }

        [$lineStart, $hasBefore] = $this->scanLine($tokens, (int) $import->chunkStart, -1);
        [$lineEnd, $hasAfter] = $this->scanLine($tokens, (int) $import->chunkEnd, 1);
        if (null !== $lineStart && !$hasBefore && null !== $lineEnd && !$hasAfter) {
            for ($i = $lineStart; $i < $lineEnd; ++$i) {
                $tokens->clear($i);
            }
        }

        // `use A\{};`
        $brace = $tokens->previousOf($import->end, '}');
        if (null !== $brace && $brace > $import->start && $tokens->hasRole($tokens->previous($brace), 'group-open')) {
            $this->remove($tokens, $import, true);
        }

        // `use;`
        $last = $tokens->previous($import->end);
        if ($tokens->is($last, T_USE, T_FUNCTION, T_CONST)) {
            $this->remove($tokens, $import, true);
        }
    }

    /** @return array{int|null, bool} the next line break on one side, and whether anything stands before it */
    private function scanLine(Buffer $tokens, int $index, int $direction): array
    {
        $hasContent = false;
        for ($i = $tokens->nonEmptySibling($index, $direction); null !== $i; $i = $tokens->nonEmptySibling($i, $direction)) {
            if (!$tokens->isWhitespace($i)) {
                $hasContent = true;
            } elseif (str_starts_with($tokens->text($i), "\n")) {
                return [$i, $hasContent];
            }
        }

        return [null, $hasContent];
    }
}
