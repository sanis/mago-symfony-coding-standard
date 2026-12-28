<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Syntax\NodeKind;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `trim_array_spaces`: `[ 1, 2 ]` becomes `[1, 2]`.
 *
 * The formatter does the same except next to a comment, which this rule
 * finishes.
 *
 * Ported from `TrimArraySpacesFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class TrimArraySpacesRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'trim_array_spaces';
    }

    protected function name(): string
    {
        return 'Trim array spaces';
    }

    protected function message(): string
    {
        return 'Write an array without spaces after its opening and before its closing bracket.';
    }

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        if (!$tokens->parses) {
            return;
        }

        $nodes = CurrentFile::nodes($tokens, $context->file);
        foreach ($nodes->of(NodeKind::Array, NodeKind::LegacyArray) as $array) {
            $start = $nodes->first($array);
            $end = $nodes->last($array);
            if (null !== $start && NodeKind::LegacyArray === $array->kind) {
                $start = $tokens->next($start);
            }

            if (null === $start || null === $end) {
                continue;
            }

            $next = $start + 1;
            $previous = $end - 1;
            $first = $next + 1;
            $last = $tokens->is($previous, T_WHITESPACE) ? $previous - 1 : $previous;
            if (
                $this->isInlineWhitespace($tokens, $next)
                && (
                    !$tokens->is($first, T_COMMENT, T_DOC_COMMENT)
                    || $first === $last
                    || $this->isInlineWhitespace($tokens, $first + 1)
                    || str_starts_with($tokens->all[$first]->text, '/*')
                )
            ) {
                yield [$start, [[$next, $next, '']]];
            }

            if ($previous !== $next && $this->isInlineWhitespace($tokens, $previous) && !$tokens->is($last, ',')) {
                yield [$end, [[$previous, $previous, '']]];
            }
        }
    }

    private function isInlineWhitespace(Tokens $tokens, int $index): bool
    {
        return $tokens->is($index, T_WHITESPACE) && '' === trim($tokens->all[$index]->text, " \t");
    }
}
