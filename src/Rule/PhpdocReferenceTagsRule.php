<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\PhpDoc\Tags;
use Sanis\MagoSymfony\Syntax\AbstractReportRule;

/**
 * Only the tags of the PHPDoc reference, the generics of static analysers
 * without `@template-covariant`, and `@psalm-return`.
 *
 * A tag that starts with a capital, holds a `\` or is followed by `(` may be an
 * annotation of a library, such as `@ORM\Entity`, and is not reported.
 */
final class PhpdocReferenceTagsRule extends AbstractReportRule
{
    private const ALLOWED = [
        // https://docs.phpdoc.org/3.0/guide/references/phpdoc/tags/index.html
        'api',
        'author',
        'category',
        'copyright',
        'deprecated',
        'example',
        'filesource',
        'final',
        'global',
        'ignore',
        'internal',
        'license',
        'link',
        'method',
        'package',
        'param',
        'property',
        'property-read',
        'property-write',
        'return',
        'see',
        'since',
        'source',
        'subpackage',
        'throws',
        'todo',
        'uses',
        'used-by',
        'var',
        'version',
        'inheritdoc',
        'inheritDoc',
        // Generics, also with the prefix of an analyser.
        'template',
        'template-contravariant',
        'template-extends',
        'template-implements',
        'template-use',
        'extends',
        'implements',
        'use',
        'psalm-template',
        'psalm-template-contravariant',
        'psalm-extends',
        'psalm-implements',
        'psalm-use',
        'phpstan-template',
        'phpstan-template-contravariant',
        'phpstan-extends',
        'phpstan-implements',
        'phpstan-use',
        // Conditional return types.
        'psalm-return',
    ];

    protected function code(): string
    {
        return 'phpdoc_reference_tags';
    }

    protected function name(): string
    {
        return 'PHPDoc reference tags';
    }

    protected function description(): string
    {
        return 'Use only the tags of the PHPDoc reference in a docblock.';
    }

    protected function reports(SourceFile $file): iterable
    {
        foreach (Tags::of(CurrentFile::tokens($file->contents)) as [$name, $span, $annotation]) {
            $isAnnotationClass = ucfirst($name) === $name || str_contains($name, '\\') || str_contains($annotation->getContent(), '@'.$name.'(');
            if (!$isAnnotationClass && !in_array($name, self::ALLOWED, true)) {
                yield [$span, sprintf('`@%s` is not a tag of the PHPDoc reference.', $name)];
            }
        }
    }
}
