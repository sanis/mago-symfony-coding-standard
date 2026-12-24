<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_order` with Symfony's order: `@param`, `@return`, `@throws`.
 *
 * Ported from `PhpdocOrderFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocOrderRule extends AbstractDocBlockRule
{
    private const ORDER = [
        'param',
        'phpstan-param',
        'psalm-param',
        'return',
        'phpstan-return',
        'psalm-return',
        'throws',
        'phpstan-throws',
        'psalm-throws',
    ];

    protected function fixerName(): string
    {
        return 'phpdoc_order';
    }

    protected function name(): string
    {
        return 'PHPDoc order';
    }

    protected function message(): string
    {
        return 'Order PHPDoc annotations as @param, @return, @throws.';
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        $successors = self::ORDER;
        while (count($successors) >= 3) {
            $predecessor = array_shift($successors);
            $docBlock = $this->moveBefore($predecessor, $successors, $docBlock);
        }

        $predecessors = self::ORDER;
        $last = array_pop($predecessors);

        return $this->moveAfter($last, $predecessors, $docBlock);
    }

    /** @param list<string> $before */
    private function moveBefore(string $move, array $before, string $content): string
    {
        $docBlock = new DocBlock($content);
        $moved = $docBlock->getAnnotationsOfType([$move]);
        $others = $docBlock->getAnnotationsOfType($before);
        if ([] === $moved || [] === $others) {
            return $content;
        }

        $end = $moved[count($moved) - 1]->end;
        $line = $docBlock->getLine($end);
        foreach ($others as $other) {
            // Appending to a line keeps the other line numbers valid.
            if (null !== $line && $other->start < $end) {
                $line->content .= $other->getContent();
                $other->remove();
            }
        }

        return $docBlock->getContent();
    }

    /** @param list<string> $after */
    private function moveAfter(string $move, array $after, string $content): string
    {
        $docBlock = new DocBlock($content);
        $moved = $docBlock->getAnnotationsOfType([$move]);
        $others = $docBlock->getAnnotationsOfType($after);
        if ([] === $moved || [] === $others) {
            return $content;
        }

        $start = $moved[0]->start;
        $line = $docBlock->getLine($start);
        foreach (array_reverse($others) as $other) {
            if (null !== $line && $other->end > $start) {
                $line->content = $other->getContent().$line->content;
                $other->remove();
            }
        }

        return $docBlock->getContent();
    }
}
