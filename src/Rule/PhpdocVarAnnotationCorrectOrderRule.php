<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_var_annotation_correct_order`: in a `@var` or its `type`
 * alias, the type comes before the variable.
 *
 * Ported from `PhpdocVarAnnotationCorrectOrderFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocVarAnnotationCorrectOrderRule extends AbstractDocBlockRule
{
    protected function fixerName(): string
    {
        return 'phpdoc_var_annotation_correct_order';
    }

    protected function name(): string
    {
        return 'PHPDoc var annotation order';
    }

    protected function message(): string
    {
        return 'Write the type before the variable.';
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        if (false === stripos($docBlock, '@var') && false === stripos($docBlock, '@type')) {
            return $docBlock;
        }

        return Preg::replace(
            '/(@(?:type|var)\s*)(\$\S+)(\h+)([^\$\v](?:[^<\s]|<[^>]*>)*)(\s|\*)/i',
            '$1$4$3$2$5',
            $docBlock,
        );
    }
}
