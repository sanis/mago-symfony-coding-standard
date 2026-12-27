<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

use Sanis\MagoSymfony\Syntax\CommentRemoval;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * Removes the annotations of some tags, and the docblock when nothing is left.
 * Unlike PHP-CS-Fixer it leaves a docblock without which the code would be read
 * as other tokens.
 *
 * Ported from PHP-CS-Fixer's `GeneralPhpdocAnnotationRemoveFixer`
 * (MIT, see THIRD_PARTY_NOTICES.md).
 */
abstract class AbstractAnnotationRemovalRule extends AbstractEditRule
{
    /** @return list<string> the tag names without the `@`, matched case-sensitively */
    abstract protected function tags(): array;

    final protected function edits(Tokens $tokens): iterable
    {
        $gone = CommentRemoval::docBlocks($tokens);
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_DOC_COMMENT)) {
                continue;
            }

            $doc = new DocBlock($token->text);
            $annotations = $doc->getAnnotationsOfType($this->tags());
            if ([] === $annotations) {
                continue;
            }

            foreach ($annotations as $annotation) {
                $annotation->remove();
            }

            $content = $doc->getContent();

            if ('' !== $content) {
                yield $index => [$token->pos, $token->pos + strlen($token->text), $content];

                continue;
            }

            $removal = $this->removal($tokens, $index);
            unset($gone[$index]);
            if (CommentRemoval::joinTokens($tokens, $gone, [$index => $removal[2]])) {
                continue;
            }

            $gone[$index] = $removal[2];

            yield $index => $this->withNeighbours($tokens, $index, ...$removal);
        }
    }
}
