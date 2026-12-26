<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\Arguments;
use Sanis\MagoSymfony\Syntax\FunctionCall;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `dir_constant`: `dirname(__FILE__)` becomes `__DIR__`. Unlike
 * PHP-CS-Fixer it leaves an argument that is more than `__FILE__`.
 *
 * Ported from `DirConstantFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class DirConstantRule extends AbstractFunctionCallRule
{
    protected function fixerName(): string
    {
        return 'dir_constant';
    }

    protected function name(): string
    {
        return 'Dir constant';
    }

    protected function message(): string
    {
        return 'Use `__DIR__` instead of `dirname(__FILE__)`.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        foreach ($calls->named('dirname') as $call) {
            if (
                1 !== count($call->arguments)
                || !$call->hasOnlyPlainArguments()
                || Arguments::isUsedFurther($tokens, $call)
                || Arguments::isAssignedByReference($tokens, $call)
            ) {
                continue;
            }

            $file = Arguments::token($tokens, $call, 0);
            if (null !== $file && $tokens->is($file, T_FILE)) {
                yield $call->name => $this->replaceCall($tokens, $call, $file);
            }
        }
    }

    /** Takes whitespace with the brackets as PHP-CS-Fixer does, which keeps it around comments. */
    private function replaceCall(Tokens $tokens, FunctionCall $call, int $file): Rewrite
    {
        $rewrite = new Rewrite($tokens);
        $rewrite->replace($file, '__DIR__');

        if (null !== $call->trailingComma) {
            if (!self::isBeforeComment($tokens, $call->trailingComma)) {
                $rewrite->deleteWhitespaceAfter($call->trailingComma);
            }

            $rewrite->delete($call->trailingComma);
        }

        foreach ([$call->close, $call->open] as $bracket) {
            if (!self::isBeforeComment($tokens, $bracket)) {
                $rewrite->deleteWhitespaceBefore($bracket);
            }

            $rewrite->delete($bracket);
        }

        $rewrite->deleteWhitespaceAfter($call->open);
        $rewrite->delete($call->name);

        return $rewrite;
    }

    private static function isBeforeComment(Tokens $tokens, int $index): bool
    {
        $next = $tokens->is($index + 1, T_WHITESPACE) ? $index + 2 : $index + 1;

        return $tokens->is($next, T_COMMENT, T_DOC_COMMENT);
    }
}
