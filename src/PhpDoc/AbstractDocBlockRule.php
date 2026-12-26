<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * A rule that rewrites docblocks one at a time.
 *
 * Each changed docblock is one issue whose fix replaces the whole comment. Mago
 * skips a fix that overlaps one already applied, so when several rules change
 * the same docblock, `mago lint --fix` has to be repeated until nothing changes.
 */
abstract class AbstractDocBlockRule extends AbstractEditRule
{
    final protected function edits(Tokens $tokens): iterable
    {
        $state = $this->prepare($tokens);

        foreach ($tokens->all as $index => $token) {
            if ($token->is(T_DOC_COMMENT)) {
                yield $index => [$token->pos, $token->pos + strlen($token->text), $this->fix($token->text, $index, $tokens, $state)];
            }
        }
    }

    /** Gathers what {@see fix()} needs to know about the whole file. */
    protected function prepare(Tokens $tokens): mixed
    {
        return null;
    }

    /**
     * Returns the docblock as it should be.
     *
     * @param int $index the position of the docblock token
     */
    abstract protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string;
}
