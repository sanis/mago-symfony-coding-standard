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
 * PHP-CS-Fixer `standardize_increment`: `$i += 1` becomes `++$i` and `$i -= 1`
 * becomes `--$i`.
 *
 * Unlike PHP-CS-Fixer, which looks back for a variable, the operator goes where
 * the syntax tree says the assigned expression starts.
 *
 * Ported from `StandardizeIncrementFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class StandardizeIncrementRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'standardize_increment';
    }

    protected function name(): string
    {
        return 'Standardize increment';
    }

    protected function message(): string
    {
        return 'Use `++` or `--` to add or subtract one.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = CurrentFile::nodes($tokens, $file);
        $offsets = null;
        foreach ($nodes->of(NodeKind::Assignment) as $node) {
            $children = $nodes->children($node);
            if (3 !== count($children)) {
                continue;
            }

            $start = $nodes->first($children[0]);
            $operator = $nodes->first($children[1]);
            $one = $nodes->first($children[2]);
            $offsets ??= $nodes->offsets();
            if (
                null === $start
                || null === $operator
                || null === $one
                || !$tokens->is($operator, T_PLUS_EQUAL, T_MINUS_EQUAL)
                || '1' !== $nodes->text($children[2])
                || !$this->endsExpression($tokens, $tokens->next($one), $offsets)
            ) {
                continue;
            }

            $sign = $tokens->is($operator, T_PLUS_EQUAL) ? '+' : '-';
            $rewrite = new Rewrite($tokens);
            for ($i = (int) $tokens->previous($operator) + 1; $i <= $one; ++$i) {
                // Comments and line breaks stay.
                if ($tokens->is($i, T_COMMENT, T_DOC_COMMENT) || $tokens->is($i, T_WHITESPACE) && $this->keepsLine($tokens, $i)) {
                    continue;
                }

                $rewrite->delete($i);
            }

            // `-$a -= 1` would otherwise read `-- -$a`.
            $glued = str_ends_with($tokens->all[$start - 1]->text ?? '', $sign);
            $rewrite->prepend($start, ($glued ? ' ' : '').$sign.$sign);

            yield $operator => $rewrite;
        }
    }

    /** Line breaks alone, or the one that ends a `//` or `#` comment. */
    private function keepsLine(Tokens $tokens, int $whitespace): bool
    {
        return (
            '' === trim($tokens->all[$whitespace]->text, "\r\n")
                || $tokens->is($whitespace - 1, T_COMMENT)
                && !str_starts_with($tokens->all[$whitespace - 1]->text, '/*')
        );
    }

    /** @param array<int, true> $offsets */
    private function endsExpression(Tokens $tokens, ?int $index, array $offsets): bool
    {
        if (null === $index) {
            return false;
        }

        if ($tokens->is($index, ord(']'))) {
            return isset($offsets[$index]);
        }

        if ($tokens->is($index, ord(';'), ord(')'), ord(','), ord(':'), T_CLOSE_TAG)) {
            return true;
        }

        // The `}` of `->{...}` and `${...}`, not of a block.
        if (!$tokens->is($index, ord('}'))) {
            return false;
        }

        $open = $tokens->blockStart($index);

        return null !== $open && $tokens->is($tokens->previous($open), T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, ord('$'));
    }
}
