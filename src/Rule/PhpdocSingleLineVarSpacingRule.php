<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractEditRule;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_single_line_var_spacing`: single spaces in a one-line
 * `@var`.
 *
 * As in PHP-CS-Fixer, a comment opened with two stars and no space before the
 * tag, which PHP reads as a plain comment, becomes a docblock.
 *
 * Ported from `PhpdocSingleLineVarSpacingFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocSingleLineVarSpacingRule extends AbstractEditRule
{
    protected function fixerName(): string
    {
        return 'phpdoc_single_line_var_spacing';
    }

    protected function name(): string
    {
        return 'PHPDoc single line var spacing';
    }

    protected function message(): string
    {
        return 'Write a one-line `@var` with single spaces.';
    }

    protected function edits(Tokens $tokens): iterable
    {
        foreach ($tokens->all as $index => $token) {
            if (!$token->is([T_COMMENT, T_DOC_COMMENT])) {
                continue;
            }

            $fixed = Preg::replaceCallback(
                '#^/\*\*\h*@var\h+(\S+)\h*(\$\S+)?\h*([^\n]*)\*/$#',
                static fn (array $matches): string => rtrim(implode(' ', array_filter(
                    ['/** @var', ...array_slice(array_values($matches), 1)],
                    static fn (string $part): bool => '' !== $part,
                ))).' */',
                $token->text,
            );

            yield $index => [$token->pos, $token->pos + strlen($token->text), $fixed];
        }
    }
}
