<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

/**
 * A docblock as editable lines, grouped into annotations.
 *
 * Ported from PHP-CS-Fixer's `DocBlock\DocBlock` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class DocBlock
{
    /** @var list<Line> */
    private array $lines = [];

    /** @var list<Annotation>|null */
    private ?array $annotations = null;

    public function __construct(string $content)
    {
        $parts = preg_split('/([^\n\r]+\R*)/', $content, -1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_DELIM_CAPTURE);
        foreach ($parts === false ? [$content] : $parts as $part) {
            $this->lines[] = new Line($part);
        }
    }

    /** @return list<Line> */
    public function getLines(): array
    {
        return $this->lines;
    }

    public function getLine(int $position): ?Line
    {
        return $this->lines[$position] ?? null;
    }

    public function getContent(): string
    {
        return implode('', array_map(static fn (Line $line): string => $line->content, $this->lines));
    }

    /** @return list<Annotation> */
    public function getAnnotations(): array
    {
        if ($this->annotations !== null) {
            return $this->annotations;
        }

        $this->annotations = [];
        $total = count($this->lines);
        for ($index = 0; $index < $total; ++$index) {
            if ($this->lines[$index]->containsATag()) {
                $length = $this->annotationLength($index);
                $annotation = new Annotation(array_slice($this->lines, $index, $length), $index);
                $this->annotations[] = $annotation;
                $index = $annotation->end;
            }
        }

        return $this->annotations;
    }

    /**
     * @param list<string> $names tag names without the `@`
     *
     * @return list<Annotation>
     */
    public function getAnnotationsOfType(array $names): array
    {
        return array_values(array_filter(
            $this->getAnnotations(),
            static fn (Annotation $annotation): bool => in_array($annotation->getTagName(), $names, true),
        ));
    }

    private function annotationLength(int $start): int
    {
        $index = $start;
        while (($line = $this->getLine(++$index)) !== null) {
            if ($line->containsATag()) {
                break;
            }

            if (!$line->containsUsefulContent()) {
                // A blank line ends the annotation unless its description goes on after it.
                $next = $this->getLine($index + 1);
                if ($next === null || !$next->containsUsefulContent() || $next->containsATag()) {
                    break;
                }
            }
        }

        return $index - $start;
    }
}
