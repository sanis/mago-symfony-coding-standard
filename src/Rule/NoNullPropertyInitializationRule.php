<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\ClassElements;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_null_property_initialization`: removes `= null` from
 * properties without a type.
 *
 * Ported from `NoNullPropertyInitializationFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoNullPropertyInitializationRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'no_null_property_initialization';
    }

    protected function name(): string
    {
        return 'No null property initialization';
    }

    protected function message(): string
    {
        return 'A property without a type is `null` already.';
    }

    private const MODIFIERS = ['public', 'protected', 'private', 'static', 'var'];

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        foreach ((new ClassElements($tokens))->all as $class) {
            if (T_CLASS !== $class->kind && T_TRAIT !== $class->kind) {
                continue;
            }

            foreach ($class->members as $member) {
                if (ClassMember::PROPERTY === $member->kind) {
                    yield from $this->property($tokens, $member);
                }
            }
        }
    }

    /** @return iterable<array{int, non-empty-list<array{int, int, string}>}> */
    private function property(Tokens $tokens, ClassMember $member): iterable
    {
        $consumed = -1;
        foreach ($member->modifiers as $modifier) {
            if ($modifier->first <= $consumed || !in_array($modifier->name, self::MODIFIERS, true)) {
                continue;
            }

            $current = $tokens->next($modifier->last);
            if (null !== $current && $tokens->is($current, T_STATIC)) {
                $current = $tokens->next($current);
            }

            if (null === $current) {
                return;
            }

            $consumed = $current;
            while (null !== $current && $tokens->is($current, T_VARIABLE)) {
                $variable = $current;
                $current = $tokens->next($variable);
                if (null !== $current && '=' === $tokens->all[$current]->text) {
                    $value = $tokens->next($current);
                    // Unlike upstream, `null` has to be the whole value, not the start of an expression.
                    $after = null === $value ? null : $tokens->next($value);
                    if (null !== $value && null !== $after && in_array($tokens->all[$after]->text, [',', ';', '{'], true) && in_array(strtolower($tokens->all[$value]->text), ['null', '\null'], true)) {
                        yield [$variable, [[$variable + 1, $value, $this->kept($tokens, $variable + 1, $value)]]];
                    }

                    $current = null === $value ? null : $tokens->next($value);
                }

                if (null === $current || ',' !== $tokens->all[$current]->text) {
                    break;
                }

                $current = $tokens->next($current);
                if (null !== $current && $tokens->is($current, T_STATIC)) {
                    $current = $tokens->next($current);
                }
            }
        }
    }

    /** The comments and line breaks, which stay. */
    private function kept(Tokens $tokens, int $first, int $last): string
    {
        $kept = '';
        for ($i = $first; $i <= $last; ++$i) {
            $token = $tokens->all[$i];
            if ($token->is([T_COMMENT, T_DOC_COMMENT]) || $token->is(T_WHITESPACE) && str_contains($token->text, "\n")) {
                $kept .= $token->text;
            }
        }

        return $kept;
    }
}
