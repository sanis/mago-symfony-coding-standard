<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\TagRenamer;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_no_alias_tag` with Symfony's replacements. Inline tags
 * such as `{@link}` are left as they are.
 *
 * Ported from `PhpdocNoAliasTagFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocNoAliasTagRule extends AbstractDocBlockRule
{
    private const REPLACEMENTS = [
        'const' => 'var',
        'link' => 'see',
        'property-read' => 'property',
        'property-write' => 'property',
        'type' => 'var',
    ];

    protected function fixerName(): string
    {
        return 'phpdoc_no_alias_tag';
    }

    protected function name(): string
    {
        return 'No alias PHPDoc tags';
    }

    protected function message(): string
    {
        return 'Use the PHPDoc tag this one is an alias of.';
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        // Text in quotes is left as it is.
        return TagRenamer::rename(
            '/(["\'])[^\1]*\1(*SKIP)(*FAIL)|(?<!\{@)(?<=@)(?P<tag>'.implode('|', array_keys(self::REPLACEMENTS)).')(?!\})/',
            self::REPLACEMENTS,
            $docBlock,
        );
    }
}
