<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\TagRenamer;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `general_phpdoc_tag_rename` with Symfony's options: the tag
 * `inheritDocs` loses its plural `s`, also as an inline tag and in any case.
 *
 * Ported from `GeneralPhpdocTagRenameFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class GeneralPhpdocTagRenameRule extends AbstractDocBlockRule
{
    protected function fixerName(): string
    {
        return 'general_phpdoc_tag_rename';
    }

    protected function name(): string
    {
        return 'PHPDoc tag rename';
    }

    protected function message(): string
    {
        return 'The tag is `@inheritDoc`, without a plural `s`.';
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        // Text in quotes is left as it is.
        return TagRenamer::rename(
            '/(["\'])[^\1]*\1(*SKIP)(*FAIL)|\b(?<=@)(?P<tag>inheritdocs)\b/i',
            ['inheritdocs' => 'inheritDoc'],
            $docBlock,
        );
    }
}
