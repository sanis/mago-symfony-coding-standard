<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

use Mago\Sdk\Span;
use Sanis\MagoSymfony\Syntax\Tokens;

/** The tags of every docblock of a file, with where each is. */
final class Tags
{
    private function __construct()
    {
    }

    /**
     * A tag is one that starts its line: an `@` further in is text, an example
     * or an annotation inside another. Tags in code blocks are examples too.
     *
     * @return iterable<array{string, Span, string}> the name without `@`, where it is, and the annotation
     */
    public static function of(Tokens $tokens): iterable
    {
        foreach ($tokens->all as $token) {
            if (!$token->is(T_DOC_COMMENT)) {
                continue;
            }

            $docBlock = new DocBlock($token->text);
            $annotations = [];
            foreach ($docBlock->getAnnotations() as $annotation) {
                $annotations[$annotation->start] = $annotation->getContent();
            }

            $offset = $token->pos;
            $inCode = false;
            foreach ($docBlock->getLines() as $number => $line) {
                if (1 === preg_match('~^\h*\*?\h*(?:```|</?code>)~', $line->content, $fence)) {
                    $inCode = str_ends_with($fence[0], '```') ? !$inCode : !str_contains($fence[0], '/');
                } elseif (!$inCode && 1 === preg_match('~^\h*(?:/\*\*|\*)\h?@([A-Za-z][\w\\\\-]*)(?=\s|\(|:|\*/|$)~', $line->content, $match)) {
                    $at = $offset + (int) strpos($line->content, '@');

                    yield [$match[1], new Span($at, $at + strlen($match[1]) + 1), $annotations[$number] ?? $line->content];
                }

                $offset += strlen($line->content);
            }
        }
    }
}
