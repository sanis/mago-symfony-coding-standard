<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Imports\Usages;
use Sanis\MagoSymfony\Syntax\AbstractReportRule;

/**
 * No `Enum` at the end of an enumeration's name.
 *
 * A class that ends in `Class` or `Enum` is left alone: the word is often what
 * the class is about, as in `SourceClass`. So is an enumeration whose name PHP
 * refuses without the suffix, such as `ListEnum`.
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
                if (NodeKind::LocalIdentifier === $child->kind && 1 === preg_match('/^(.+)Enum$/', $file->getText($child), $matches) && self::canName($matches[1])) {
                    yield [$child->span, 'Leave the suffix `Enum` out of the name.'];
                }
            }
        }
    }

    /** Whether PHP takes the word as the name of an enumeration. */
    private static function canName(string $word): bool
    {
        return \PhpToken::tokenize('<?php '.$word)[1]->is(T_STRING) && ('resource' === strtolower($word) || !Usages::isReservedType($word));
    }
}
