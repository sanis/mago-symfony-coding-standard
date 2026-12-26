<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\AbstractCodeRule;
use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rewrite\Token;
use Sanis\MagoSymfony\Rewrite\Unfixable;

/**
 * PHP-CS-Fixer `no_alternative_syntax` with its default `fix_non_monolithic_code: true`.
 *
 * Ported from `NoAlternativeSyntaxFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoAlternativeSyntaxRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'no_alternative_syntax';
    }

    protected function name(): string
    {
        return 'No alternative syntax';
    }

    protected function message(): string
    {
        return 'Use braces instead of the alternative syntax.';
    }

    protected function apply(Code $code): void
    {
        // The change of each block still open, walking backwards: the opening
        // and the end of one block must be fixed together or not at all.
        $blocks = [];
        for ($index = $code->count() - 1; $index >= 0; --$index) {
            if ($code->is($index, T_ELSEIF)) {
                $open = $code->next($index);
                if (null !== $open && $code->is($open, '(')) {
                    $this->closeBefore($code, $index, $code->next($code->blockEnd($open)), $blocks);
                }
            } elseif ($code->is($index, T_ELSE)) {
                $this->closeBefore($code, $index, $code->next($index), $blocks);
            } elseif ($code->is($index, T_IF, T_FOREACH, T_WHILE, T_FOR, T_SWITCH, T_DECLARE)) {
                $this->openBlock($code, $index, $blocks);
            } elseif ($code->is($index, T_ENDIF, T_ENDFOREACH, T_ENDWHILE, T_ENDFOR, T_ENDSWITCH, T_ENDDECLARE)) {
                $blocks[] = $this->closeBlock($code, $index);
            }
        }
    }

    /** @param list<int> $blocks */
    private function openBlock(Code $code, int $index, array &$blocks): void
    {
        $colon = $code->next($code->blockEnd((int) $code->nextOf($index, '(')));
        if (null === $colon || !$code->is($colon, ':')) {
            return;
        }

        $tokens = [Token::of('{')];
        if (!$code->is($colon - 1, T_WHITESPACE)) {
            array_unshift($tokens, Token::of(' ', T_WHITESPACE));
        }

        if (!$code->is($colon + 1, T_WHITESPACE)) {
            $tokens[] = Token::of(' ', T_WHITESPACE);
        }

        $code->resume(array_pop($blocks) ?? throw new Unfixable('A block without an end.'), $index);
        $code->clear($colon);
        $code->insert($colon, ...$tokens);
    }

    /** @return int the change the rest of the block belongs to */
    private function closeBlock(Code $code, int $index): int
    {
        $semicolon = $code->next($index);
        $change = $code->change($index);
        $code->set($index, '}');
        if (null !== $semicolon && $code->is($semicolon, ';')) {
            $code->clear($semicolon);
        }

        return $change;
    }

    /** `else:` and `elseif (...):` close the block before them and open their own. */
    /** @param list<int> $blocks */
    private function closeBefore(Code $code, int $index, ?int $colon, array $blocks): void
    {
        if (null === $colon || !$code->is($colon, ':')) {
            return;
        }

        $keyword = $code->token($index);
        $tokens = [Token::of('}'), Token::of(' ', T_WHITESPACE), Token::of(T_ELSE === $keyword->id ? 'else' : 'elseif', $keyword->id)];
        if (!$code->is($index + 1, T_WHITESPACE)) {
            $tokens[] = Token::of(' ', T_WHITESPACE);
        }

        $code->resume($blocks[array_key_last($blocks)] ?? throw new Unfixable('A block without an end.'), $index);
        $code->clear($index);
        $code->insert($index, ...$tokens);
        $colon += count($tokens);

        $opening = [Token::of('{')];
        if (!$code->is($colon + 1, T_WHITESPACE)) {
            $opening[] = Token::of(' ', T_WHITESPACE);
        }

        $code->clear($colon);
        $code->insert($colon, ...$opening);
    }
}
