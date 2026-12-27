<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Imports\Buffer;
use Sanis\MagoSymfony\Imports\Imports;
use Sanis\MagoSymfony\PhpDoc\AbstractEditRule;
use Sanis\MagoSymfony\Syntax\ClassBodies;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_blank_lines_after_phpdoc`: removes the blank lines between a
 * docblock and what it documents.
 *
 * Before the statements listed here the docblock is not taken to document them.
 * Unlike PHP-CS-Fixer it leaves a docblock on the line of the opening tag, or
 * after a space on that of an import, where the formatter keeps the blank line.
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
        $imports = null;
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

            // The formatter keeps the blank line on the line of the opening tag, and
            // on that of an import after a space.
            if (
                $tokens->is($before, T_OPEN_TAG)
                && !str_contains($tokens->all[$before]->text, "\n")
                || $before < ($index - 1)
                && $tokens->is($before, ord(';'))
                && in_array($tokens->all[$before]->pos, $imports ??= self::ends($tokens), true)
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

    /** @return list<int|null> the offset of the `;` of each import */
    private static function ends(Tokens $tokens): array
    {
        $buffer = new Buffer(implode('', array_column($tokens->all, 'text')));

        return array_map(
            static fn (int $index): ?int => $buffer->at($buffer->nextOf($index, ';', T_CLOSE_TAG) ?? $index)->pos,
            Imports::indexes($buffer),
        );
    }
}
