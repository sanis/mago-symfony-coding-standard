<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `declare_strict_types` with the `remove` strategy: takes
 * `strict_types` out of a `declare`, and the whole statement when nothing else
 * is declared. Off in the preset.
 *
 * Ported from `DeclareStrictTypesFixer` (MIT, see THIRD_PARTY_NOTICES.md),
 * without its other strategies, which Symfony does not use.
 */
final class DeclareStrictTypesRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'declare_strict_types';
    }

    protected function name(): string
    {
        return 'No strict types declaration';
    }

    protected function message(): string
    {
        return 'Do not declare `strict_types`.';
    }

    protected function isRisky(): bool
    {
        return true;
    }

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        if (!$tokens->parses || !$this->isMonolithicPhp($tokens)) {
            return;
        }

        foreach ($tokens->all as $declare => $token) {
            if (!$token->is(T_DECLARE)) {
                continue;
            }

            $open = $tokens->next($declare);
            $close = null === $open ? null : $tokens->blockEnd($open);
            if (null === $close) {
                continue;
            }

            for ($name = $tokens->next($open); null !== $name && $name < $close; $name = $tokens->next($name)) {
                if (0 !== strcasecmp('strict_types', $tokens->all[$name]->text)) {
                    continue;
                }

                $equals = $tokens->next($name);
                $value = null === $equals || '=' !== $tokens->all[$equals]->text ? null : $tokens->next($equals);
                if (null === $value || !$tokens->is($value, T_LNUMBER)) {
                    continue;
                }

                yield [$declare, [$this->removal($tokens, $declare, $open, $close, $name, $value)]];

                return;
            }
        }
    }

    /** PHP alone, but for a `#!` line. */
    private function isMonolithicPhp(Tokens $tokens): bool
    {
        $openings = 0;
        foreach ($tokens->all as $index => $token) {
            if ($token->is(T_OPEN_TAG_WITH_ECHO) || $token->is(T_OPEN_TAG) && ++$openings > 1) {
                return false;
            }

            if ($token->is(T_INLINE_HTML) && (0 !== $index || 1 !== preg_match('/^#!.+$/', $token->text))) {
                return false;
            }
        }

        return true;
    }

    /** @return array{int, int, string} */
    private function removal(Tokens $tokens, int $declare, int $open, int $close, int $name, int $value): array
    {
        $before = (int) $tokens->previous($name);
        $after = (int) $tokens->next($value);
        if ('(' === $tokens->all[$before]->text && $after === $close) {
            // The statement ends with `;` or with the closing tag.
            return [$declare, $tokens->next($close) ?? $close, ''];
        }

        $texts = [];
        for ($i = $open; $i <= $close; ++$i) {
            $texts[$i] = $i >= $name && $i <= $value ? '' : $tokens->all[$i]->text;
        }

        // The comma that set `strict_types` apart goes with it, and the spaces in its place.
        $comma = ',' === $tokens->all[$before]->text ? $before : $after;
        $following = (int) $tokens->next($comma === $before ? $value : $after);
        $texts[$comma] = '';
        for ($i = $following - 1; $i > $open && ('' === $texts[$i] || $tokens->is($i, T_WHITESPACE)); --$i) {
        }

        $spacing = implode('', array_slice($texts, $i + 1 - $open, $following - $i - 1));
        for ($j = $i + 1; $j < $following; ++$j) {
            $texts[$j] = '';
        }

        $texts[$following] = ltrim($spacing, " \t").$texts[$following];

        return [$open, $close, implode('', $texts)];
    }
}
