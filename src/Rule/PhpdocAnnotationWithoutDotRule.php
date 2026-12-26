<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\Annotation;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_annotation_without_dot`: a description of one sentence
 * starts with a lowercase letter and ends without a dot.
 *
 * Ported from `PhpdocAnnotationWithoutDotFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocAnnotationWithoutDotRule extends AbstractDocBlockRule
{
    private const TAGS = ['throws', 'return', 'param', 'internal', 'deprecated', 'var'];

    private const TAGS_WITH_TYPES = ['param', 'return', 'throws', 'var'];

    protected function fixerName(): string
    {
        return 'phpdoc_annotation_without_dot';
    }

    protected function name(): string
    {
        return 'PHPDoc annotation without dot';
    }

    protected function message(): string
    {
        return 'Write the annotation description as a phrase: lowercase first letter, no final dot.';
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        $doc = new DocBlock($docBlock);
        foreach ($doc->getAnnotationsOfType(self::TAGS) as $annotation) {
            $this->fixAnnotation($doc, $annotation);
        }

        return $doc->getContent();
    }

    private function fixAnnotation(DocBlock $doc, Annotation $annotation): void
    {
        $following = $doc->getLine($annotation->end + 1);
        // A line without an asterisk makes the docblock malformed.
        if (null !== $following && !str_starts_with(ltrim($following->content), '*')) {
            return;
        }

        $content = $annotation->getContent();
        $startLine = $doc->getLine($annotation->start);
        $endLine = $doc->getLine($annotation->end);
        // One dot, and at the end: otherwise there are sentences, and they stay.
        if (
            null === $startLine
            || null === $endLine
            || !Preg::match('/[.。]\h*$/', $content)
            || Preg::match('/[.。](?!\h*$)/', $content)
        ) {
            return;
        }

        $endLine->content = Preg::replace('/(?<![.。])[.。]\h*(\H+)$/', '\1', $endLine->content);

        $type = in_array($annotation->getTagName(), self::TAGS_WITH_TYPES, true)
            ? '(?:'.preg_quote(implode('|', $annotation->getTypes()), '/').'\s+(?:\$\w+\s+)?)'
            : '';
        $pattern = '/^(\s*\*\s*@\w+\s+'.$type.')(\p{Lu}?(?=\p{Ll}|\p{Zs}))(.*)$/';
        $lower = static fn (array $matches): string => (
            $matches[1]
            .(function_exists('mb_strtolower') ? mb_strtolower($matches[2]) : strtolower($matches[2]))
            .$matches[3]
        );

        $startLine->content =
            preg_replace_callback($pattern.'u', $lower, $startLine->content, 1)
                ?? preg_replace_callback($pattern, $lower, $startLine->content, 1)
                ?? $startLine->content;
    }
}
