<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\Tokens;

/** Ported from PHP-CS-Fixer `LowercaseKeywordsFixer` (MIT, see THIRD_PARTY_NOTICES.md). */
final class LowercaseKeywordsRule extends AbstractCodeRule
{
    private const KEYWORDS = [T_ABSTRACT, T_ARRAY, T_AS, T_BREAK, T_CALLABLE, T_CASE, T_CATCH, T_CLASS, T_CLONE, T_CONST, T_CONTINUE, T_DECLARE, T_DEFAULT, T_DO, T_ECHO, T_ELSE, T_ELSEIF, T_EMPTY, T_ENDDECLARE, T_ENDFOR, T_ENDFOREACH, T_ENDIF, T_ENDSWITCH, T_ENDWHILE, T_EVAL, T_EXIT, T_EXTENDS, T_FINAL, T_FINALLY, T_FN, T_FOR, T_FOREACH, T_FUNCTION, T_GLOBAL, T_GOTO, T_IF, T_IMPLEMENTS, T_INCLUDE, T_INCLUDE_ONCE, T_INSTANCEOF, T_INSTEADOF, T_INTERFACE, T_ISSET, T_LIST, T_LOGICAL_AND, T_LOGICAL_OR, T_LOGICAL_XOR, T_NAMESPACE, T_NEW, T_PRINT, T_PRIVATE, T_PROTECTED, T_PUBLIC, T_REQUIRE, T_REQUIRE_ONCE, T_RETURN, T_STATIC, T_SWITCH, T_THROW, T_TRAIT, T_TRY, T_UNSET, T_USE, T_VAR, T_WHILE, T_YIELD, T_YIELD_FROM, T_ENUM, T_MATCH, T_READONLY];

    protected function fixerName(): string
    {
        return 'lowercase_keywords';
    }

    protected function name(): string
    {
        return 'Lowercase keywords';
    }

    protected function message(): string
    {
        return 'Write PHP keywords in lowercase.';
    }

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        if (!$tokens->parses) {
            return;
        }

        foreach ($tokens->all as $i => $token) {
            if (T_NAME_RELATIVE === $token->id) {
                $lower = 'namespace'.substr($token->text, 9);
            } elseif (
                in_array($token->id, self::KEYWORDS, true)
                || in_array($token->getTokenName(), ['T_PRIVATE_SET', 'T_PROTECTED_SET', 'T_PUBLIC_SET'], true)
                || T_STRING === $token->id
                && 0 === strcasecmp('class', $token->text)
                && $tokens->is($tokens->previous($i), T_DOUBLE_COLON)
                && !$tokens->is($tokens->next($i), '(')
            ) {
                $lower = strtolower($token->text);
            } else {
                continue;
            }

            if ($lower !== $token->text) {
                yield [$i, [[$i, $i, $lower]]];
            }
        }
    }
}
