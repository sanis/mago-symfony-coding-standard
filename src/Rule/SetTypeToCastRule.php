<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Rewrite;

/**
 * PHP-CS-Fixer `set_type_to_cast`: `settype($a, 'int');` becomes
 * `$a = (int) $a;` where the returned value is not used.
 *
 * Ported from `SetTypeToCastFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class SetTypeToCastRule extends AbstractFunctionCallRule
{
    private const CASTS = [
        'array' => '(array)',
        'bool' => '(bool)',
        'boolean' => '(bool)',
        'double' => '(float)',
        'float' => '(float)',
        'int' => '(int)',
        'integer' => '(int)',
        'object' => '(object)',
        'string' => '(string)',
    ];

    protected function fixerName(): string
    {
        return 'set_type_to_cast';
    }

    protected function name(): string
    {
        return 'settype to cast';
    }

    protected function message(): string
    {
        return 'Cast instead of calling `settype()`.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        $tokens = $calls->tokens;
        foreach ($calls->named('settype') as $call) {
            // PHP-CS-Fixer leaves `\settype()`, and a call the token before shows to
            // be used. This rule also checks the token after and `for` headers.
            $before = $this->before($tokens, $call->name);
            $after = $tokens->next($call->close);
            if (
                $call->qualified
                || 2 !== count($call->arguments)
                || !$call->hasOnlyPlainArguments()
                || null !== $before
                && !$tokens->is($before, T_OPEN_TAG)
                && !in_array($tokens->all[$before]->text, [';', '{', '}'], true)
                || null !== $after
                && ';' !== $tokens->all[$after]->text
                && !$tokens->is($after, T_CLOSE_TAG)
                || self::inForHeader($tokens, $call->name)
            ) {
                continue;
            }

            $variable = (int) $tokens->next($call->open);
            $comma = (int) $tokens->next($variable);
            if (!$tokens->is($variable, T_VARIABLE) || '$this' === $tokens->all[$variable]->text || ',' !== $tokens->all[$comma]->text) {
                continue;
            }

            $type = (int) $tokens->next($comma);
            if (!$tokens->is($type, T_CONSTANT_ENCAPSED_STRING) || $tokens->next($type) <= $call->arguments[1][1]) {
                continue;
            }

            $typeName = strtolower(trim($tokens->all[$type]->text, '"\''));
            if ('null' !== $typeName && !isset(self::CASTS[$typeName])) {
                continue;
            }

            $name = $tokens->all[$variable]->text;
            $value = 'null' === $typeName ? 'null' : self::CASTS[$typeName].' '.$name;

            $rewrite = new Rewrite($tokens);
            $removed = [$call->open, $variable, $comma, $type, $call->close];
            if (null !== $call->trailingComma) {
                $removed[] = $call->trailingComma;
            }

            $rewrite->delete(...$removed);
            // The whitespace between the removed tokens goes with them, up to a comment.
            for ($i = $call->name + 1; isset($tokens->all[$i]); ++$i) {
                if ($tokens->is($i, T_WHITESPACE)) {
                    $rewrite->delete($i);
                } elseif (!in_array($i, $removed, true)) {
                    break;
                }
            }

            $rewrite->replace($call->name, $name.' = '.$value);

            yield $call->name => $rewrite;
        }
    }
}
