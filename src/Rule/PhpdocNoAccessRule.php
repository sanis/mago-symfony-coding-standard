<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractAnnotationRemovalRule;

/**
 * PHP-CS-Fixer `phpdoc_no_access`.
 *
 * Ported from `PhpdocNoAccessFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocNoAccessRule extends AbstractAnnotationRemovalRule
{
    protected function fixerName(): string
    {
        return 'phpdoc_no_access';
    }

    protected function name(): string
    {
        return 'No PHPDoc access tags';
    }

    protected function message(): string
    {
        return 'Remove `@access`; the declaration already says who has access.';
    }

    protected function tags(): array
    {
        return ['access'];
    }
}
