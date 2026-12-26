<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\PhpDoc\TypeExpression;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_var_without_name`: the `@var` of a property does not
 * repeat its name.
 *
 * Ported from `PhpdocVarWithoutNameFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocVarWithoutNameRule extends AbstractDocBlockRule
{
    /** By name, as older PHP versions lack some of these tokens. */
    private const MODIFIERS = [
        'T_PRIVATE',
        'T_PROTECTED',
        'T_PUBLIC',
        'T_VAR',
        'T_READONLY',
        'T_PRIVATE_SET',
        'T_PROTECTED_SET',
        'T_PUBLIC_SET',
    ];

    protected function fixerName(): string
    {
        return 'phpdoc_var_without_name';
    }

    protected function name(): string
    {
        return 'PHPDoc var without name';
    }

    protected function message(): string
    {
        return 'Leave the property name out of its `@var`.';
    }

    /** @return array<int, true> the docblocks in front of a property or another member with a modifier */
    protected function prepare(Tokens $tokens): mixed
    {
        $hasClass = false;
        $docBlocks = [];
        // The innermost `(` or `{` around each token.
        $open = [];
        foreach ($tokens->all as $index => $token) {
            $hasClass =
                $hasClass
                || $token->is(T_TRAIT)
                || $token->is(T_CLASS) && !$tokens->is($tokens->previous($index), T_DOUBLE_COLON);

            if ($token->is(T_DOC_COMMENT)) {
                if ($this->isForProperty($tokens, $index, '(' === end($open))) {
                    $docBlocks[$index] = true;
                }
            } elseif ('(' === $token->text) {
                $open[] = '(';
            } elseif ($token->is([ord('{'), T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
                $open[] = '{';
            } elseif (')' === $token->text || '}' === $token->text) {
                array_pop($open);
            }
        }

        return $hasClass ? $docBlocks : [];
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        if (!isset($state[$index])) {
            return $docBlock;
        }

        $doc = new DocBlock($docBlock);
        $nested = $this->nestedLines($doc);
        foreach ($doc->getAnnotationsOfType(['type', 'var']) as $annotation) {
            $line = $doc->getLine($annotation->start);
            if (null === $line || isset($nested[$annotation->start])) {
                continue;
            }

            $names = [];
            preg_match_all('/ \$'.TypeExpression::REGEX_IDENTIFIER.'(?<!\$this)/', $line->content, $names);
            foreach ($names[0] as $name) {
                $line->content = str_replace($name, '', $line->content);
            }
        }

        return $doc->getContent();
    }

    private function isForProperty(Tokens $tokens, int $index, bool $inParentheses): bool
    {
        $next = $tokens->next($index);
        if ($tokens->is($next, T_STATIC)) {
            $next = $tokens->next((int) $next);
        }

        if (null === $next || !in_array($tokens->all[$next]->getTokenName(), self::MODIFIERS, true)) {
            return false;
        }

        // PHP-CS-Fixer tells a promoted property's visibility from a property's.
        return !$inParentheses || !$tokens->is($next, T_PUBLIC, T_PROTECTED, T_PRIVATE);
    }

    /** @return array<int, true> the lines inside a `{` ... `}` of the docblock, such as an array shape */
    private function nestedLines(DocBlock $doc): array
    {
        $depth = 0;
        $nested = [];
        foreach ($doc->getLines() as $index => $line) {
            if (Preg::match('/\s*\*\s*}$/', $line->content)) {
                --$depth;
            }

            if ($depth > 0) {
                $nested[$index] = true;
            }

            if (Preg::match('/\s\{$/', $line->content)) {
                ++$depth;
            }
        }

        return $nested;
    }
}
