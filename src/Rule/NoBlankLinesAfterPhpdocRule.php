<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractEditRule;
use Sanis\MagoSymfony\Syntax\ClassBodies;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_blank_lines_after_phpdoc`: removes the blank lines between a
 * docblock and what it documents.
 *
 * Before the statements listed here the docblock is not taken to document them.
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

            // An import is left alone; a trait use and a closure's `use` are not imports.
            if ($next->is(T_USE)) {
                $bodies ??= new ClassBodies($tokens);
                $after = $tokens->next($index + 2);
                if (!$bodies->isMember($index + 2) && (null === $after || '(' !== $tokens->all[$after]->text)) {
                    continue;
                }
            }

            yield $index + 1 => [$space->pos, $space->pos + strlen($space->text), (string) strrchr($space->text, "\n")];
        }
    }
}
