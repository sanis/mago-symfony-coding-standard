<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_short_bool_cast`: `!!$a` becomes `(bool)$a`.
 *
 * `!!$a instanceof A` is left alone: a cast would bind to `$a` alone.
 *
 * Ported from `NoShortBoolCastFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoShortBoolCastRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'no_short_bool_cast';
    }

    protected function name(): string
    {
        return 'No short bool cast';
    }

    protected function message(): string
    {
        return 'Cast with `(bool)` instead of `!!`.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = CurrentFile::nodes($tokens, $file);
        $instanceofs = [];
        foreach ($nodes->of(NodeKind::UnaryPrefix) as $node) {
            $first = $nodes->first($node);
            $operand = $nodes->children($node)[1] ?? null;
            if (null !== $first && null !== $operand && 'instanceof' === ($nodes->binary($nodes->unwrap($operand))[1] ?? null)) {
                $instanceofs[$first] = true;
            }
        }

        // From the end, as PHP-CS-Fixer pairs the `!` of `!!!$a`.
        for ($second = count($tokens->all) - 1; $second > 0; --$second) {
            if (!$tokens->is($second, ord('!'))) {
                continue;
            }

            $first = $tokens->previous($second);
            if (null === $first || !$tokens->is($first, ord('!'))) {
                continue;
            }

            if (!isset($instanceofs[$second])) {
                $rewrite = new Rewrite($tokens);
                $rewrite->delete($first);
                // Whitespace after a comment stays, as it may end a `//` one.
                for ($i = $first + 1; $i < $second; ++$i) {
                    if ($tokens->is($i, T_WHITESPACE) && !$tokens->is($i - 1, T_COMMENT, T_DOC_COMMENT)) {
                        $rewrite->delete($i);
                    }
                }

                $rewrite->replace($second, '(bool)');

                yield $first => $rewrite;
            }

            $second = $first;
        }
    }
}
