<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\PhpDoc\AbstractEditRule;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_blank_lines_after_phpdoc`: removes the blank lines between a
 * docblock and what it documents.
 *
 * Before the statements listed here the docblock is not taken to document them.
 * Unlike PHP-CS-Fixer it leaves a docblock on the line of the opening tag, or
 * after a space behind other code, where the formatter decides.
 *
 * Ported from `NoBlankLinesAfterPhpdocFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoBlankLinesAfterPhpdocRule extends AbstractEditRule
{
    private const UNDOCUMENTED = [
        T_BREAK,
        T_COMMENT,
        T_CONTINUE,
        T_DECLARE,
        T_DOC_COMMENT,
        T_GOTO,
        T_INCLUDE,
        T_INCLUDE_ONCE,
        T_NAMESPACE,
        T_REQUIRE,
        T_REQUIRE_ONCE,
        T_RETURN,
        T_THROW,
    ];

    protected function fixerName(): string
    {
        return 'no_blank_lines_after_phpdoc';
    }

    protected function name(): string
    {
        return 'No blank lines after PHPDoc';
    }

    protected function message(): string
    {
        return 'Remove the blank lines between the docblock and what it documents.';
    }

    protected function edits(Tokens $tokens): iterable
    {
        $bodies = null;
        foreach ($tokens->all as $index => $token) {
            $space = $tokens->all[$index + 1] ?? null;
            $next = $tokens->all[$index + 2] ?? null;
            if (
                !$token->is(T_DOC_COMMENT)
                || null === $space
                || null === $next
                || !$space->is(T_WHITESPACE)
                || substr_count($space->text, "\n") < 2
                || $next->is(self::UNDOCUMENTED)
            ) {
                continue;
            }

            $before = $index - 1;
            if ($tokens->is($before, T_WHITESPACE) && !str_contains($tokens->all[$before]->text, "\n")) {
                --$before;
            }

            // After the opening tag, or after a space behind other code on the
            // line, the formatter keeps the blank line or removes it itself.
            if (
                !str_contains($tokens->all[$before]->text, "\n")
                && (
                    $before
                    < $index - 1
                    || $tokens->is($before, T_OPEN_TAG)
                )
            ) {
                continue;
            }

            // An import is left alone; a trait use and a closure's `use` are not imports.
            if ($next->is(T_USE)) {
                $bodies ??= CurrentFile::classBodies($tokens);
                $after = $tokens->next($index + 2);
                if (!$bodies->isMember($index + 2) && (null === $after || '(' !== $tokens->all[$after]->text)) {
                    continue;
                }
            }

            yield $index + 1 => [$space->pos, $space->pos + strlen($space->text), (string) strrchr($space->text, "\n")];
        }
    }
}
