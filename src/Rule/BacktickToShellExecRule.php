<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `backtick_to_shell_exec`: a command in backticks is passed to
 * `shell_exec()`. As PHP-CS-Fixer, not one that holds a quote or a backtick.
 *
 * Ported from `BacktickToShellExecFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 * Unlike it, leaves the code alone where `shell_exec` is another function, and
 * quotes a command that is only a variable, as backticks make a string of it.
 */
final class BacktickToShellExecRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'backtick_to_shell_exec';
    }

    protected function name(): string
    {
        return 'Backtick to shell exec';
    }

    protected function message(): string
    {
        return 'Call `shell_exec()` instead of using backticks.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $calls = null;
        $open = null;
        // The braces open inside the backticks, where a backtick starts another command.
        $depth = 0;
        foreach ($tokens->all as $index => $token) {
            if (null !== $open) {
                if ($token->is([ord('{'), T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
                    ++$depth;
                } elseif ($token->is(ord('}'))) {
                    --$depth;
                }
            }

            if (!$token->is(ord('`')) || $depth > 0) {
                continue;
            }

            if (null === $open) {
                $open = $index;

                continue;
            }

            [$first, $open] = [$open, null];
            $calls ??= GlobalFunctionCalls::of($file->contents);
            $rewrite = $calls->reachesGlobal($first, 'shell_exec') ? $this->call($tokens, $first, $index) : null;
            if (null !== $rewrite) {
                yield $first => $rewrite;
            }
        }
    }

    private function call(Tokens $tokens, int $open, int $close): ?Rewrite
    {
        for ($i = $open + 1; $i < $close; ++$i) {
            // Quotes and backticks are escaped differently in backticks.
            if ($tokens->is($i, T_ENCAPSED_AND_WHITESPACE) && 1 === preg_match('/[`"\']/', $tokens->all[$i]->text)) {
                return null;
            }
        }

        $rewrite = new Rewrite($tokens);
        // A command without variables is one string, with the quotes around its only token.
        $plain = $close === ($open + 2) && $tokens->is($open + 1, T_ENCAPSED_AND_WHITESPACE);
        $rewrite->replace($open, $plain ? 'shell_exec(' : 'shell_exec("');
        $rewrite->replace($close, $plain ? ')' : '")');
        if ($plain) {
            $rewrite->replace($open + 1, '"'.$tokens->all[$open + 1]->text.'"');
        }

        return $rewrite;
    }
}
