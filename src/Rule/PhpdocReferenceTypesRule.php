<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\PhpDoc\Annotation;
use Sanis\MagoSymfony\PhpDoc\Line;
use Sanis\MagoSymfony\PhpDoc\Tags;
use Sanis\MagoSymfony\Syntax\AbstractReportRule;

/**
 * No types that only static analysers know, other than generics, class
 * constants and callables, and conditional types only in `@psalm-return`.
 *
 * A plain word may name a class, so only types that cannot are reported: array
 * and object shapes, integer ranges and names with a hyphen.
 */
final class PhpdocReferenceTypesRule extends AbstractReportRule
{
    /** The tags whose first word after the name is a type. */
    private const TYPED = [
        'extends',
        'global',
        'implements',
        'param',
        'property',
        'property-read',
        'property-write',
        'psalm-return',
        'return',
        'throws',
        'use',
        'var',
        'template-extends',
        'template-implements',
        'template-use',
        'psalm-extends',
        'psalm-implements',
        'psalm-use',
        'phpstan-extends',
        'phpstan-implements',
        'phpstan-use',
    ];

    /** Hyphenated names that generics and callable types are written with. */
    private const ALLOWED = ['array-key', 'class-string', 'pure-callable', 'pure-closure'];

    protected function code(): string
    {
        return 'phpdoc_reference_types';
    }

    protected function name(): string
    {
        return 'PHPDoc reference types';
    }

    protected function description(): string
    {
        return 'Use only the types of the PHPDoc reference in a docblock.';
    }

    protected function reports(SourceFile $file): iterable
    {
        foreach (Tags::of(CurrentFile::tokens($file->contents)) as [$name, $span, $annotation]) {
            if (!in_array($name, self::TYPED, true)) {
                continue;
            }

            $content = (string) preg_replace('/(?<![\w\\\\-])non-empty-(array|list)(?=\h*\{)/i', '$1', $annotation->getContent());
            $type = $annotation->getTypesContent() ?? (new Annotation([new Line($content)], 0))->getTypesContent();
            if (null === $type) {
                continue;
            }

            // What a string of a literal type says is no type.
            $type = (string) preg_replace('/\'(?:\\\\.|[^\'\\\\])*\'|"(?:\\\\.|[^"\\\\])*"/s', "''", $type);
            $found = $this->unknown($type, 'psalm-return' === $name);
            if (null !== $found) {
                yield [$span, sprintf('`@%s` uses %s, which the PHPDoc reference does not have.', $name, $found)];
            }
        }
    }

    private function unknown(string $type, bool $mayBeConditional): ?string
    {
        if (!$mayBeConditional && 1 === preg_match('/(?:\$\w+|\b[A-Z]\w*)\s+is\s[^?]+\?/', $type)) {
            return 'a conditional type outside `@psalm-return`';
        }

        if (1 === preg_match('/(?<![\w\\\\-])(?:array|list|object)\h*\{/i', $type)) {
            return 'a shape';
        }

        if (1 === preg_match('/(?<![\w\\\\-])int</i', $type)) {
            return 'an integer range';
        }

        preg_match_all('/(?<![\w\\\\$-])[a-z]+(?:-[a-z]+)+(?![\w-])/i', $type, $matches);
        foreach ($matches[0] as $word) {
            if (!in_array(strtolower($word), self::ALLOWED, true)) {
                return sprintf('`%s`', $word);
            }
        }

        return null;
    }
}
