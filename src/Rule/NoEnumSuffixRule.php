<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractReportRule;

/**
 * No `Enum` at the end of an enumeration's name.
 *
 * A class that ends in `Class` or `Enum` is left alone: the word is often what
 * the class is about, as in `SourceClass`.
 */
final class NoEnumSuffixRule extends AbstractReportRule
{
    protected function code(): string
    {
        return 'no_enum_suffix';
    }

    protected function name(): string
    {
        return 'No enum suffix';
    }

    protected function description(): string
    {
        return 'Do not end the name of an enumeration in `Enum`.';
    }

    protected function reports(SourceFile $file): iterable
    {
        foreach ($file->getNodes(NodeKind::Enum) as $enum) {
            foreach ($file->getChildren($enum) as $child) {
                if (NodeKind::LocalIdentifier === $child->kind && 1 === preg_match('/[a-z0-9_]Enum$/', $file->getText($child))) {
                    yield [$child->span, 'Leave the suffix `Enum` out of the name.'];
                }
            }
        }
    }
}
