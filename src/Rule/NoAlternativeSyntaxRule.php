<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Rewrite\AbstractCodeRule;
use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rewrite\Statement;
use Sanis\MagoSymfony\Rewrite\Token;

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
        $kept = $this->blocksToKeep($code);
        for ($index = $code->count() - 1; $index >= 0; --$index) {
            $block = isset($kept[$index]) ? null : $this->blockAt($code, $index);
            if (null !== $block) {
                $this->writeBraces($code, $index, $block);
            }
        }
    }

    private function blockAt(Code $code, int $index): ?Statement
    {
        if (
            !$code->is($index, T_IF, T_FOREACH, T_WHILE, T_FOR, T_SWITCH, T_DECLARE)
            || !Statement::opensAlternative($code, $index)
        ) {
            return null;
        }

        return Statement::at($code, $index);
    }

    /** @return array<int, true> */
    private function blocksToKeep(Code $code): array
    {
        $kept = [];
        $alternative = [];
        for ($index = 0; $index < $code->count(); ++$index) {
            $block = $code->is($index, T_IF) ? $this->blockAt($code, $index) : null;
            if (
                null === $block
                || null === $block->outerElse
                || $code->is($block->parts[count($block->parts) - 1]['keyword'], T_ELSE)
                || !isset($alternative[$block->outerElse])
                && Statement::opensAlternative($code, $block->outerElse)
            ) {
                continue;
            }

            $kept[$index] = true;
            foreach ($block->parts as $part) {
                $alternative[$part['keyword']] = true;
            }
        }

        return $kept;
    }

    private function writeBraces(Code $code, int $index, Statement $block): void
    {
        $code->change($index);

        $last = count($block->parts) - 1;
        $end = (int) $code->next($block->parts[$last]['end']);
        $semicolon = $code->next($end);
        $code->set($end, '}');
        if (null !== $semicolon && $code->is($semicolon, ';')) {
            $code->clear($semicolon);
        }

        for ($part = $last; $part > 0; --$part) {
            $this->continueBlock($code, $block->parts[$part]['keyword'], $block->parts[$part]['body']);
        }

        $this->openBlock($code, $block->parts[0]['body']);
    }

    private function openBlock(Code $code, int $colon): void
    {
        $tokens = [Token::of('{')];
        if (!$code->is($colon - 1, T_WHITESPACE)) {
            array_unshift($tokens, Token::of(' ', T_WHITESPACE));
        }

        if (!$code->is($colon + 1, T_WHITESPACE)) {
            $tokens[] = Token::of(' ', T_WHITESPACE);
        }

        $code->clear($colon);
        $code->insert($colon, ...$tokens);
    }

    /** `else:` and `elseif (...):` close the block before them and open their own. */
    private function continueBlock(Code $code, int $index, int $colon): void
    {
        $keyword = $code->token($index);
        $tokens = [Token::of('}'), Token::of(' ', T_WHITESPACE), Token::of(T_ELSE === $keyword->id ? 'else' : 'elseif', $keyword->id)];
        if (!$code->is($index + 1, T_WHITESPACE)) {
            $tokens[] = Token::of(' ', T_WHITESPACE);
        }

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
