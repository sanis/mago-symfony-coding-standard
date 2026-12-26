<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Nodes;
use Sanis\MagoSymfony\Syntax\Operands;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `ternary_to_elvis_operator`: `$a ? $a : $b` becomes `$a ?: $b`.
 *
 * Ported from `TernaryToElvisOperatorFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class TernaryToElvisOperatorRule extends AbstractTokenRule
{
    /** What may stand before the condition: PHP-CS-Fixer looks no further, so not `return`. */
    private const BEFORE = ['=', '(', ',', ';', '[', '{', '}', '&=', '.=', '/=', '-=', '%=', '*=', '|=', '+=', '**=', '<<=', '>>=', '^='];

    protected function fixerName(): string
    {
        return 'ternary_to_elvis_operator';
    }

    protected function name(): string
    {
        return 'Ternary to Elvis operator';
    }

    protected function message(): string
    {
        return 'Use `?:` instead of repeating the condition.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = new Nodes($tokens, $file);
        $offsets = null;
        foreach ($nodes->of(NodeKind::Conditional) as $node) {
            $operands = $nodes->children($node);
            if (3 !== count($operands)) {
                continue;
            }

            [$condition, $then] = $operands;
            $first = $nodes->first($condition);
            $last = $nodes->last($condition);
            $thenFirst = $nodes->first($then);
            $thenLast = $nodes->last($then);
            if (null === $first || null === $last || null === $thenFirst || null === $thenLast) {
                continue;
            }

            $before = self::before($tokens, $first);
            $offsets ??= $nodes->offsets();
            if (
                null !== $before
                && !$tokens->is($before, T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO)
                && !$this->mayPrecede($tokens, $before, $offsets)
                || $this->steps($tokens, $first, $last)
                || !Operands::equal($tokens, $first, $last, $thenFirst, $thenLast)
            ) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            Operands::remove($tokens, $rewrite, $thenFirst, $thenLast);

            yield $thenFirst => $rewrite;
        }
    }

    /** @param array<int, true> $offsets */
    private function mayPrecede(Tokens $tokens, int $index, array $offsets): bool
    {
        if (!in_array($tokens->all[$index]->text, self::BEFORE, true)) {
            return false;
        }

        if ($tokens->is($index, ord('['))) {
            return isset($offsets[(int) $tokens->blockEnd($index)]);
        }

        if (!$tokens->is($index, ord('{'))) {
            return true;
        }

        $opener = $tokens->previous($index);
        if ($tokens->is($opener, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, ord('$'))) {
            return false;
        }

        return (
            !$tokens->is($opener, T_DOUBLE_COLON)
                || !$tokens->is($tokens->next((int) $tokens->blockEnd($index)), ord(';'), T_CLOSE_TAG, T_DOUBLE_COLON)
        );
    }

    /** Whether the condition changes a variable, so that running it twice counts. */
    private function steps(Tokens $tokens, int $first, int $last): bool
    {
        for ($i = $first; $i <= $last; ++$i) {
            if ($tokens->is($i, T_INC, T_DEC)) {
                return true;
            }
        }

        return false;
    }
}
