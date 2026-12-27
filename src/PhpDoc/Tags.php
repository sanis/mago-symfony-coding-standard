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

    /** @return iterable<array{string, Span, Annotation}> the tags of every docblock, see {@see self::in()} */
    public static function of(Tokens $tokens): iterable
    {
        foreach ($tokens->all as $token) {
            if ($token->is(T_DOC_COMMENT)) {
                foreach (self::in($token) as $tag) {
                    yield $tag;
                }
            }
        }
    }

    /**
     * A tag is one that starts its line: an `@` further in is text, an example
     * or an annotation inside another. Tags in code blocks are examples too.
     *
     * @return iterable<array{string, Span, Annotation}> the name without `@`, where it is, and the annotation
     */
    public static function in(\PhpToken $token): iterable
    {
        $docBlock = new DocBlock($token->text);
        $annotations = [];
        foreach ($docBlock->getAnnotations() as $annotation) {
            $annotations[$annotation->start] = $annotation;
        }

        $offset = $token->pos;
        // The marker that ends the code block the line is in.
        $end = null;
        foreach ($docBlock->getLines() as $number => $line) {
            if (null !== $end || 1 === preg_match('~^\h*\*?\h*(?:```|<code>)~', $line->content)) {
                preg_match_all('~```|</?code>~', $line->content, $markers);
                foreach ($markers[0] as $marker) {
                    if ($marker === $end) {
                        $end = null;
                    } elseif (null === $end) {
                        $end = match ($marker) {
                            '```' => '```',
                            '<code>' => '</code>',
                            default => null,
                        };
                    }
                }
            } elseif (1 === preg_match('~^\h*(?:/\*\*|\*)\h?@([A-Za-z][\w\\\\-]*)(?=\s|\(|:|\*/|$)~', $line->content, $match)) {
                $at = $offset + (int) strpos($line->content, '@');

                yield [$match[1], new Span($at, $at + strlen($match[1]) + 1), $annotations[$number] ?? new Annotation([$line], $number)];
            }

            $offset += strlen($line->content);
        }
    }
}
