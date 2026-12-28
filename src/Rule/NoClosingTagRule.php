<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\Tokens;

/** Ported from PHP-CS-Fixer `NoClosingTagFixer` (MIT, see THIRD_PARTY_NOTICES.md). */
final class NoClosingTagRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'no_closing_tag';
    }

    protected function name(): string
    {
        return 'No closing tag';
    }

    protected function message(): string
    {
        return 'Omit the closing tag in a file containing only PHP.';
    }

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        $end = count($tokens->all) - 1;
        if (!$tokens->parses || !$tokens->is(0, T_OPEN_TAG) || !$tokens->is($end, T_CLOSE_TAG)) {
            return;
        }

        for ($i = 1; $i < $end; ++$i) {
            if ($tokens->is($i, T_CLOSE_TAG, T_HALT_COMPILER)) {
                return;
            }
        }

        $last = $tokens->previous($end) ?? 0;
        $keep = $tokens->is($end - 1, T_WHITESPACE) ? $end - 2 : $end - 1;
        if ($tokens->is($last, T_OPEN_TAG, ';') || $tokens->is($last, '}') && Code::parses($this->text($tokens, 0, $keep))) {
            yield [$end, [[$keep + 1, $end, '']]];

            return;
        }

        // Span the insertion point so semicolon_after_instruction cannot
        // insert a second semicolon there in the same pass.
        $replacement = $tokens->all[$last]->text.';'.$this->text($tokens, $last + 1, $keep);
        yield [$end, [[$last, $end, $replacement]]];
    }
}
