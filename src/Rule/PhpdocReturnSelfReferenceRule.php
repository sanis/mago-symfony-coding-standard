<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\Annotation;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\PhpDoc\TypeExpression;
use Sanis\MagoSymfony\Syntax\ClassBodies;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_return_self_reference`: in the `@return` of a method,
 * writes a reference to the object or its class as `$this`, `self` or `static`.
 *
 * Ported from `PhpdocReturnSelfReferenceFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocReturnSelfReferenceRule extends AbstractDocBlockRule
{
    private const REPLACEMENTS = [
        'this' => '$this',
        '@this' => '$this',
        '$self' => 'self',
        '@self' => 'self',
        '$static' => 'static',
        '@static' => 'static',
    ];

    private const MODIFIERS = [T_STATIC, T_FINAL, T_ABSTRACT, T_PRIVATE, T_PROTECTED, T_PUBLIC];

    protected function fixerName(): string
    {
        return 'phpdoc_return_self_reference';
    }

    protected function name(): string
    {
        return 'PHPDoc return self reference';
    }

    protected function message(): string
    {
        return 'Write the self reference as `$this`, `self` or `static`.';
    }

    /** @return array<int, true> the docblocks of methods */
    protected function prepare(Tokens $tokens): array
    {
        $docBlocks = [];
        $bodies = new ClassBodies($tokens);
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_FUNCTION) || !$bodies->isMember($index)) {
                continue;
            }

            $first = $index;
            while (null !== ($previous = $tokens->previous($first)) && $tokens->is($previous, ...self::MODIFIERS)) {
                $first = $previous;
            }

            $docBlock = $first - 1;
            while ($tokens->is($docBlock, T_WHITESPACE)) {
                --$docBlock;
            }

            if ($tokens->is($docBlock, T_DOC_COMMENT)) {
                $docBlocks[$docBlock] = true;
            }
        }

        return $docBlocks;
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        assert(is_array($state));
        if (!isset($state[$index])) {
            return $docBlock;
        }

        $doc = new DocBlock($docBlock);
        $returns = $doc->getAnnotationsOfType(['return']);
        if ([] !== $returns) {
            $this->replaceTypes($doc, $returns[0]);
        }

        return $doc->getContent();
    }

    private function replaceTypes(DocBlock $doc, Annotation $annotation): void
    {
        $types = $annotation->getTypes();
        $replaced = array_map(
            static fn (string $type): string => self::REPLACEMENTS[strtolower($type)] ?? $type,
            $types,
        );
        $pattern = '{^(?:\h*\*|/\*\*)[\h*]*@return\h+'.TypeExpression::REGEX_TYPES.'(?:(?:[*\h\v]|\&?[\.\$\s]).*)?\r?$}is';
        if ($types === $replaced || !Preg::match($pattern, $annotation->getContent(), $matches)) {
            return;
        }

        $original = $matches['types'];
        $glue = Preg::match('/^\h*([|&])/', substr($original, strlen($types[0])), $found) ? $found[1] : '|';
        $lines = Preg::split('/([^\n\r]+\R*)/', implode($glue, $replaced));

        // A type written over several lines is replaced line by line.
        foreach (Preg::split('/([^\n\r]+\R*)/', $original) as $offset => $part) {
            $line = $doc->getLine($annotation->start + $offset);
            $position = null === $line ? false : strpos($line->content, $part);
            if (null !== $line && false !== $position && isset($lines[$offset])) {
                $line->content = substr_replace($line->content, $lines[$offset], $position, strlen($part));
            }
        }
    }
}
