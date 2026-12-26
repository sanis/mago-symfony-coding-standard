<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\Annotation;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_separation` with Symfony's groups.
 *
 * Tags of one kind or group stay together; other tags, listed or not, are
 * separated by one blank line.
 *
 * Ported from `PhpdocSeparationFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocSeparationRule extends AbstractDocBlockRule
{
    private const GROUPS = [
        ['Annotation', 'NamedArgumentConstructor', 'Target'],
        ['author', 'copyright', 'license'],
        ['category', 'package', 'subpackage'],
        ['property', 'property-read', 'property-write'],
        ['deprecated', 'link', 'see', 'since'],
    ];

    protected function fixerName(): string
    {
        return 'phpdoc_separation';
    }

    protected function name(): string
    {
        return 'PHPDoc separation';
    }

    protected function message(): string
    {
        return 'Keep PHPDoc annotations of one kind together and separate different kinds with one blank line.';
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        $doc = new DocBlock($docBlock);
        $this->separateDescription($doc);
        $this->separateAnnotations($doc);

        return $doc->getContent();
    }

    private function separateDescription(DocBlock $doc): void
    {
        foreach ($doc->getLines() as $position => $line) {
            if ($line->containsATag()) {
                break;
            }

            if ($line->containsUsefulContent() && true === $doc->getLine($position + 1)?->containsATag()) {
                $line->addBlank();

                break;
            }
        }
    }

    private function separateAnnotations(DocBlock $doc): void
    {
        $annotations = $doc->getAnnotations();
        for ($position = 1, $count = count($annotations); $position < $count; ++$position) {
            $first = $annotations[$position - 1];
            $second = $annotations[$position];

            if ($this->belongTogether($first, $second)) {
                $this->removeLines($doc, $first->end + 1, $second->start);
            } elseif ($first->end === ($second->start - 1)) {
                $doc->getLine($first->end)?->addBlank();
            } else {
                // Keeps the one blank line right before the second annotation.
                $this->removeLines($doc, $first->end + 1, $second->start - 1);
            }
        }
    }

    private function removeLines(DocBlock $doc, int $from, int $until): void
    {
        for ($position = $from; $position < $until; ++$position) {
            $doc->getLine($position)?->remove();
        }
    }

    private function belongTogether(Annotation $first, Annotation $second): bool
    {
        $firstTag = $this->tagOf($first);
        $secondTag = $this->tagOf($second);
        if (null === $firstTag || null === $secondTag) {
            return false;
        }

        if ($firstTag === $secondTag) {
            return true;
        }

        foreach (self::GROUPS as $group) {
            if (in_array($firstTag, $group, true)) {
                return in_array($secondTag, $group, true);
            }
        }

        return false;
    }

    /** Unlike the plain tag name, this also reads tags such as `@Assert\Type(`. */
    private function tagOf(Annotation $annotation): ?string
    {
        return Preg::match('/@([a-zA-Z0-9_\\\\-]+(?=\s|$|\())/', $annotation->getContent(), $matches)
            ? $matches[1]
            : null;
    }
}
