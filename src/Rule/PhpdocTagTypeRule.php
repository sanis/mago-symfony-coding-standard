<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_tag_type` with Symfony's options: `@inheritDoc` is
 * written inline, as `{@inheritDoc}`.
 *
 * Ported from `PhpdocTagTypeFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocTagTypeRule extends AbstractDocBlockRule
{
    private const SPLIT = '/({?@(?:inheritdoc).*?(?:(?=\s\*\/)|(?=\n)}?))/i';

    private const TAG = '/^(?:
        (?<tag>
            (?:@(?<tag_name>.+?)(?:\s.+)?)
        )
        |
        {(?<inlined_tag>
            (?:@(?<inlined_tag_name>.+?)(?:\s.+)?)
        )}
    )$/x';

    protected function fixerName(): string
    {
        return 'phpdoc_tag_type';
    }

    protected function name(): string
    {
        return 'PHPDoc tag type';
    }

    protected function message(): string
    {
        return 'Write `@inheritDoc` as an inline tag.';
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        $parts = preg_split(self::SPLIT.'u', $docBlock, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (false === $parts) {
            $parts = preg_split(self::SPLIT, $docBlock, -1, PREG_SPLIT_DELIM_CAPTURE);
        }

        if (false === $parts) {
            return $docBlock;
        }

        for ($i = 1, $max = count($parts) - 1; $i < $max; $i += 2) {
            // Only a tag that is not inline yet gets braces.
            if (
                Preg::match(self::TAG, $parts[$i], $matches)
                && '' !== $matches['tag']
                && 'inheritdoc' === strtolower($matches['tag_name'])
            ) {
                $parts[$i] = '{'.$matches['tag'].'}';
            }
        }

        return implode('', $parts);
    }
}
