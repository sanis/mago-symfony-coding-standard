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
 * PHP-CS-Fixer `no_mixed_echo_print` with `use: echo`: a `print` statement is
 * written with `echo`.
 *
 * Ported from `NoMixedEchoPrintFixer` (MIT, see THIRD_PARTY_NOTICES.md). Unlike
 * it, only where the `print` is the whole statement, as `echo` is not an
 * expression: not in `for (;; print 1)` or `print $a or die()`.
 */
final class NoMixedEchoPrintRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'no_mixed_echo_print';
    }

    protected function name(): string
    {
        return 'No mixed echo and print';
    }

    protected function message(): string
    {
        return 'Use `echo` instead of `print`.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = null;
        $statements = [];
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_PRINT)) {
                continue;
            }

            // Where PHP-CS-Fixer changes it, not after `:` for one.
            $previous = self::before($tokens, $index);
            if (!$tokens->is($previous, ord(';'), ord('{'), ord('}'), ord(')'), T_OPEN_TAG, T_ELSE)) {
                continue;
            }

            if (null === $nodes) {
                $nodes = CurrentFile::nodes($tokens, $file);
                foreach ($nodes->of(NodeKind::ExpressionStatement) as $statement) {
                    $expression = $nodes->children($statement)[0] ?? null;
                    while (NodeKind::Expression === $expression?->kind || NodeKind::Construct === $expression?->kind) {
                        $expression = $nodes->children($expression)[0] ?? null;
                    }

                    if (NodeKind::PrintConstruct === $expression?->kind) {
                        $statements[$expression->span->start] = true;
                    }
                }
            }

            if (!isset($statements[$token->pos])) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, 'echo');

            yield $index => $rewrite;
        }
    }
}
