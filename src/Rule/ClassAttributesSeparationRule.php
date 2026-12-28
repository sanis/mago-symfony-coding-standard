<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Tokens;

/** Ported from PHP-CS-Fixer `ClassAttributesSeparationFixer` (MIT, see THIRD_PARTY_NOTICES.md). */
final class ClassAttributesSeparationRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'class_attributes_separation';
    }

    protected function name(): string
    {
        return 'Method comment separation';
    }

    protected function message(): string
    {
        return 'Keep the method next to its documentation and one blank line after a separate comment.';
    }

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        foreach (CurrentFile::classElements($tokens)->all as $class) {
            foreach ($class->members as $member) {
                if (ClassMember::METHOD !== $member->kind) {
                    continue;
                }

                $start = $member->modifiers[0]->first ?? $member->keyword;
                $comment = $tokens->is($start - 1, T_WHITESPACE) ? $start - 2 : $start - 1;
                if (!$tokens->is($comment, T_COMMENT, T_DOC_COMMENT)) {
                    continue;
                }

                $space = $this->text($tokens, $comment + 1, $start - 1);
                $lines = substr_count($space, "\n");
                $required = $tokens->is($comment, T_COMMENT) && $lines > 1 ? 2 : 1;
                if ($required === $lines) {
                    continue;
                }

                $previous = $tokens->previous($comment);
                if ($lines > 0 && null !== $previous && $tokens->is($previous, ';', '}') && $tokens->lineEnd($previous) === $comment) {
                    continue;
                }

                $newline = str_contains($space, "\r\n") ? "\r\n" : "\n";
                $before = $tokens->all[$comment - 1]->text;
                $indent = str_contains($space, "\n") ? $space : $before;
                preg_match('/[ \t]*$/D', $indent, $match);
                yield [$start, [[$comment, $start - 1, $tokens->all[$comment]->text.str_repeat($newline, $required).($match[0] ?? '')]]];
            }
        }
    }
}
