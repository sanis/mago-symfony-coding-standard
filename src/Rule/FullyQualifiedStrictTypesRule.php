<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Imports\AbstractImportRule;
use Sanis\MagoSymfony\Imports\Buffer;
use Sanis\MagoSymfony\Imports\GlobalImports;
use Sanis\MagoSymfony\Imports\Import;
use Sanis\MagoSymfony\Imports\Imports;
use Sanis\MagoSymfony\Imports\Shortener;

/**
 * PHP-CS-Fixer `fully_qualified_strict_types` with Symfony's options: a fully
 * qualified name is shortened where an import or the namespace allows it, and
 * nothing new is imported.
 *
 * Ported from `FullyQualifiedStrictTypesFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class FullyQualifiedStrictTypesRule extends AbstractImportRule
{
    protected function fixerName(): string
    {
        return 'fully_qualified_strict_types';
    }

    protected function name(): string
    {
        return 'Fully qualified strict types';
    }

    protected function message(): string
    {
        return 'Shorten the fully qualified name.';
    }

    protected function issues(Buffer $tokens): iterable
    {
        $namespaces = Imports::namespaces($tokens);
        $declarations = Imports::declarations($tokens);
        $hasGlobalImportRule = GlobalImports::apply($tokens);

        foreach ($namespaces as $namespace) {
            $uses = [];
            $statements = [];
            $backslashed = [];
            $aliases = [];
            foreach ($declarations as $import) {
                if (Import::CLASSLIKE === $import->type && $import->start >= $namespace->start && $import->start <= $namespace->end) {
                    $name = ltrim($import->fullName, '\\');
                    $uses[$name] = $import->shortName;
                    $aliases[strtolower($import->shortName)] = $name;
                    $statements[strtolower($import->shortName)] = $this->claim($tokens, $import);
                    if ($hasGlobalImportRule && !$import->aliased && GlobalImports::isGlobal($name)) {
                        $backslashed[strtolower($name)] = true;
                    }
                }
            }

            yield from (new Shortener($tokens, $namespace, $uses, $statements, $backslashed, $aliases))->issues();
        }
    }

    /**
     * An edit that changes nothing over the import statement. A fix that relies
     * on the import carries it, so that no fix of a rule that runs later, such
     * as removing the import as unused, is applied along with it.
     *
     * @return array{int, int, string}
     */
    private function claim(Buffer $tokens, Import $import): array
    {
        $start = (int) $tokens->token($import->start)->offset;
        $end = (int) $tokens->token($import->end)->offset;

        return [$start, $end, substr($tokens->original, $start, $end - $start)];
    }
}
