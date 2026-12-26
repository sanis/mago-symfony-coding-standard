<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractAnnotationRemovalRule;

/**
 * PHP-CS-Fixer `phpdoc_no_package`.
 *
 * Ported from `PhpdocNoPackageFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocNoPackageRule extends AbstractAnnotationRemovalRule
{
    protected function fixerName(): string
    {
        return 'phpdoc_no_package';
    }

    protected function name(): string
    {
        return 'No PHPDoc package tags';
    }

    protected function message(): string
    {
        return 'Remove `@package` and `@subpackage`; the namespace already says it.';
    }

    protected function tags(): array
    {
        return ['package', 'subpackage'];
    }
}
