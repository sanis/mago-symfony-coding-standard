<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\OptInRuleInterface;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Operands;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/** Ported from TernaryToNullCoalescingFixer (MIT, see THIRD_PARTY_NOTICES.md). */
final class TernaryToNullCoalescingRule extends AbstractTokenRule implements OptInRuleInterface
{
    protected function fixerName(): string
    {
        return 'ternary_to_null_coalescing';
    }

    protected function name(): string
    {
        return 'Ternary to null coalescing';
    }

    protected function message(): string
    {
        return 'Use the null coalescing operator for this isset check.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = CurrentFile::nodes($tokens, $file);
        $classes = null;
        foreach ($nodes->of(NodeKind::Conditional) as $node) {
            $parts = $nodes->children($node);
            if (3 !== count($parts)) {
                continue;
            }

            [$condition, $then] = $parts;
            $isset = $nodes->first($condition);
            $close = $nodes->last($condition);
            $first = $nodes->first($then);
            $last = $nodes->last($then);
            if (null === $isset || null === $close || null === $first || null === $last || !$tokens->is($isset, T_ISSET)) {
                continue;
            }

            // The entire condition must be a single isset(), not part of a larger expression.
            $open = $tokens->next($isset);
            $colon = $tokens->next($last);
            if (
                null === $open
                || $tokens->blockEnd($open) !== $close
                || null === $colon
                || !$tokens->is($colon, ':')
                || $tokens->is($first, '(')
                || $first === $last
                && '$this' === $tokens->all[$first]->text
                || Operands::hasSideEffects($tokens, $open + 1, $close - 1, $file->phpVersion, $classes)
                || !Operands::equal($tokens, $open + 1, $close - 1, $first, $last)
                || $this->hasAmbiguousStringOffset($tokens, $last)
            ) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            for ($i = $isset; $i < $first; ++$i) {
                if ($tokens->is($i, T_COMMENT, T_DOC_COMMENT)) {
                    if ($tokens->is($i + 1, T_WHITESPACE)) {
                        ++$i;
                    }
                } else {
                    $rewrite->delete($i);
                }
            }

            $rewrite->replace($colon, '??');

            yield $isset => $rewrite;
        }
    }

    private function hasAmbiguousStringOffset(Tokens $tokens, int $last): bool
    {
        if (!$tokens->is($last, ord(']'))) {
            return false;
        }

        $key = $tokens->previous($last);
        if (null === $key || !$tokens->is($key, T_CONSTANT_ENCAPSED_STRING) || !$tokens->is($tokens->previous($key), ord('['))) {
            return false;
        }

        $literal = ltrim($tokens->all[$key]->text, 'bB');
        $value = substr($literal, 1, -1);

        return (
            !is_numeric($value)
            && 1 === preg_match('/^\s*[+-]?[0-9]/', $value)
                || '"' === $literal[0]
                && 1 === preg_match('/^\s*[+-]?\\\\[0-7xXunrtvf]/', $value)
        );
    }
}
