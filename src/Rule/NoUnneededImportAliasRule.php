<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Imports\AbstractImportRule;
use Sanis\MagoSymfony\Imports\Buffer;

/**
 * PHP-CS-Fixer `no_unneeded_import_alias`: `use A\Foo as Foo` loses the alias.
 *
 * Ported from `NoUnneededImportAliasFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoUnneededImportAliasRule extends AbstractImportRule
{
    protected function fixerName(): string
    {
        return 'no_unneeded_import_alias';
    }

    protected function name(): string
    {
        return 'No unneeded import alias';
    }

    protected function message(): string
    {
        return 'Remove the alias, which is the name itself.';
    }

    protected function apply(Buffer $tokens): void
    {
        for ($index = $tokens->count() - 1; $index >= 0; --$index) {
            if (!$tokens->is($index, T_AS)) {
                continue;
            }

            $alias = $tokens->next($index);
            $import = $tokens->previous($index);
            if (null === $alias || null === $import || !$tokens->is($alias, T_STRING) || !$tokens->is($import, T_STRING)) {
                continue;
            }

            if ($tokens->text($import) !== $tokens->text($alias)) {
                continue;
            }

            do {
                $import = (int) $tokens->previous($import);
            } while ($tokens->is($import, T_NS_SEPARATOR, T_STRING, T_AS, ','));

            if ($tokens->hasRole($import, 'function-import', 'const-import')) {
                $import = (int) $tokens->previous($import);
            }

            // The `as` of a trait adaptation is not an import's.
            if (!($tokens->is($import, T_USE) && $tokens->hasRole($import, 'import')) && !$tokens->hasRole($import, 'group-open')) {
                continue;
            }

            $tokens->clearAndMergeWhitespace($alias);
            $tokens->clearAndMergeWhitespace($index);
        }
    }
}
