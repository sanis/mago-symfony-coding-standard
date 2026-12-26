<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `semicolon_after_instruction`: the last instruction before `?>`
 * ends with `;`.
 *
 * Ported from `SemicolonAfterInstructionFixer` (MIT, see
 * THIRD_PARTY_NOTICES.md).
 */
final class SemicolonAfterInstructionRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'semicolon_after_instruction';
    }

    protected function name(): string
    {
        return 'Semicolon after instruction';
    }

    protected function message(): string
    {
        return 'End the instruction before `?>` with `;`.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_CLOSE_TAG)) {
                continue;
            }

            $last = self::before($tokens, $index);
            if (null === $last || $tokens->is($last, ord(';'), ord('{'), ord(':'), T_OPEN_TAG) || $this->closesBlock($tokens, $last)) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->append($last, ';');

            yield $index => $rewrite;
        }
    }

    private function closesBlock(Tokens $tokens, int $index): bool
    {
        if (!$tokens->is($index, ord('}'))) {
            return false;
        }

        $open = $tokens->blockStart($index);

        return null === $open || !$tokens->isNameBrace($open);
    }
}
