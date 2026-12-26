<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\ShortDescription;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_summary`: the summary ends in a full stop.
 *
 * Ported from `PhpdocSummaryFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocSummaryRule extends AbstractDocBlockRule
{
    /** Read byte by byte, as `rtrim()` does. */
    private const PUNCTUATION = '.:。!?¡¿！？';

    protected function fixerName(): string
    {
        return 'phpdoc_summary';
    }

    protected function name(): string
    {
        return 'PHPDoc summary';
    }

    protected function message(): string
    {
        return 'End the summary with a full stop.';
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        $doc = new DocBlock($docBlock);
        $end = ShortDescription::end($doc);
        $line = null === $end ? null : $doc->getLine($end);
        if (null === $line) {
            return $docBlock;
        }

        $content = rtrim($line->content);
        // A first line ending in `:` starts a list, whose end takes no full stop.
        $isList = 1 !== $end && str_ends_with(rtrim($doc->getLine(1)->content ?? ''), ':');
        if (
            $isList
            || false !== stripos($content, '{@inheritdoc}')
            || rtrim($content, self::PUNCTUATION) !== $content
        ) {
            return $docBlock;
        }

        $line->content = $content.".\n";

        return $doc->getContent();
    }
}
