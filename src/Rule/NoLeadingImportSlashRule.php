<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Imports\AbstractImportRule;
use Sanis\MagoSymfony\Imports\Buffer;
use Sanis\MagoSymfony\Imports\Imports;

/**
 * PHP-CS-Fixer `no_leading_import_slash`: `use \Foo` becomes `use Foo`.
 *
 * Ported from `NoLeadingImportSlashFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoLeadingImportSlashRule extends AbstractImportRule
{
    protected function fixerName(): string
    {
        return 'no_leading_import_slash';
    }

    protected function name(): string
    {
        return 'No leading import slash';
    }

    protected function message(): string
    {
        return 'Remove the leading backslash of the import.';
    }

    protected function apply(Buffer $tokens): void
    {
        foreach (Imports::indexes($tokens) as $index) {
            $next = $tokens->next($index);
            if ($tokens->hasRole($next, 'function-import', 'const-import')) {
                $next = $tokens->next((int) $next);
            }

            if (null === $next || !$tokens->is($next, T_NS_SEPARATOR)) {
                continue;
            }

            $previous = (int) $tokens->previousNonWhitespace($next);
            if ($previous < ($next - 1) || $tokens->isComment($previous)) {
                $tokens->clear($next);
            } else {
                $tokens->set($next, ' ', T_WHITESPACE);
            }
        }
    }
}
