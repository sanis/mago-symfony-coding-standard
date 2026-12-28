<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Syntax\ClassBodies;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_no_useless_inheritdoc`: removes `@inheritdoc` where there
 * is nothing to inherit from, in a class or interface that neither extends,
 * implements nor uses a trait.
 *
 * Ported from `PhpdocNoUselessInheritdocFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocNoUselessInheritdocRule extends AbstractDocBlockRule
{
    protected function fixerName(): string
    {
        return 'phpdoc_no_useless_inheritdoc';
    }

    protected function name(): string
    {
        return 'No useless inheritdoc';
    }

    protected function message(): string
    {
        return 'Remove `@inheritdoc`; there is nothing to inherit from.';
    }

    /** @return array<int, true> the docblocks to remove `@inheritdoc` from */
    protected function prepare(Tokens $tokens): array
    {
        $useless = [];
        $bodies = CurrentFile::classBodies($tokens);
        for ($index = 0, $count = count($tokens->all); $index < $count; ++$index) {
            if ($this->isClassy($tokens, $index)) {
                $index = $this->inspect($tokens, $bodies, $index, $useless);
            }
        }

        return $useless;
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        assert(is_array($state));

        return isset($state[$index])
            ? Preg::replace('#(\h*(?:@{*|{*\h*@)\h*inheritdoc\h*)([^}]*)((?:}*)\h*)#i', ' $2', $docBlock)
            : $docBlock;
    }

    private function isClassy(Tokens $tokens, int $index): bool
    {
        return $tokens->is($index, T_CLASS, T_INTERFACE) && !$tokens->is($tokens->previous($index), T_DOUBLE_COLON);
    }

    /**
     * @param array<int, true> $useless
     *
     * @return int where the class or interface ends
     */
    private function inspect(Tokens $tokens, ClassBodies $bodies, int $keyword, array &$useless): int
    {
        $open = $tokens->nextOf($keyword, '{');
        $end = null === $open ? null : $tokens->blockEnd($open);
        if (null === $open || null === $end) {
            return $keyword;
        }

        $inherits = false;
        for ($index = $keyword; $index < $open; ++$index) {
            $inherits = $inherits || $tokens->is($index, T_EXTENDS, T_IMPLEMENTS);
        }

        if (!$inherits) {
            $previous = $keyword - 1;
            while ($tokens->is($previous, T_WHITESPACE)) {
                --$previous;
            }

            if ($tokens->is($previous, T_DOC_COMMENT)) {
                $useless[$previous] = true;
            }

            // A trait may bring the documentation the members inherit.
            for ($index = $open + 1; !$inherits && $index < $end; ++$index) {
                $inherits = $tokens->is($index, T_USE) && $bodies->isMember($index);
            }
        }

        for ($index = $open; $index < $end; ++$index) {
            if ($this->isClassy($tokens, $index) && $tokens->is($index, T_CLASS)) {
                $index = $this->inspect($tokens, $bodies, $index, $useless);
            } elseif (!$inherits && $tokens->is($index, T_DOC_COMMENT)) {
                $useless[$index] = true;
            }
        }

        return $end;
    }
}
