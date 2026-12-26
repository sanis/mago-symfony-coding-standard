<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_inline_tag_normalizer`: writes inline tags as `{@tag text}`.
 *
 * Ported from `PhpdocInlineTagNormalizerFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocInlineTagNormalizerRule extends AbstractDocBlockRule
{
    private const PATTERN = '#(?:@{+|{+\h*@)\h*(example|id|internal|inheritdoc|inheritdocs|link|source|toc|tutorial)\b([^}]*)(?:}+)#i';

    protected function fixerName(): string
    {
        return 'phpdoc_inline_tag_normalizer';
    }

    protected function name(): string
    {
        return 'PHPDoc inline tag normalizer';
    }

    protected function message(): string
    {
        return 'Write inline PHPDoc tags as `{@tag text}`.';
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        $normalize = static function (array $matches): string {
            $text = trim($matches[2]);

            return '{@'.$matches[1].('' === $text ? '' : ' '.$text).'}';
        };

        return (
            preg_replace_callback(self::PATTERN.'u', $normalize, $docBlock)
                ?? preg_replace_callback(self::PATTERN, $normalize, $docBlock)
                ?? $docBlock
        );
    }
}
