<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;

/** Ported from PHP-CS-Fixer `BlankLinesBeforeNamespaceFixer` (MIT, see THIRD_PARTY_NOTICES.md). */
final class BlankLinesBeforeNamespaceRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'blank_lines_before_namespace';
    }

    protected function name(): string
    {
        return 'Blank line before namespace';
    }

    protected function message(): string
    {
        return 'Leave one blank line between a comment and a namespace declaration.';
    }

    protected function apply(Code $code): void
    {
        for ($i = 0; $i < $code->count(); ++$i) {
            if (!$code->is($i, T_NAMESPACE)) {
                continue;
            }
            $comment = $code->previousNonWhitespace($i);
            if (null === $comment || !$code->isComment($comment)) {
                continue;
            }

            $space = $code->partialCode($comment + 1, $i - 1);
            $newline = str_contains($space, "\r\n") ? "\r\n" : "\n";
            if (2 !== substr_count($space, "\n")) {
                $code->change($i);
                $code->set($comment, $code->text($comment).$newline.$newline, T_COMMENT);
                if ($comment + 1 < $i) {
                    $code->clear($comment + 1);
                }
            }
        }
    }
}
