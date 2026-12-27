<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractReportRule;

/**
 * UpperCamelCase enumeration cases.
 *
 * A name in capitals only, such as `GET`, may be an acronym, so only a lower
 * case first letter and an underscore are reported; one between digits, as in
 * `V7_1`, or before a leading digit, as in `_404`, is not. Nor is `Class_`, as
 * PHP refuses a case named `Class`.
 */
final class EnumCaseNameRule extends AbstractReportRule
{
    protected function code(): string
    {
        return 'enum_case_name';
    }

    protected function name(): string
    {
        return 'Enum case name';
    }

    protected function description(): string
    {
        return 'Name enumeration cases in UpperCamelCase.';
    }

    protected function reports(SourceFile $file): iterable
    {
        foreach ($file->getNodes(NodeKind::EnumCase) as $case) {
            foreach ($file->getChildren($case) as $item) {
                $name = NodeKind::EnumCaseItem === $item->kind ? $file->getFirstDescendant($item, NodeKind::LocalIdentifier) : null;
                if (null !== $name && 'Class_' !== $file->getText($name) && 1 === preg_match('/^[a-z]|(?!^)(?<![0-9])_|_(?![0-9])/', $file->getText($name))) {
                    yield [$name->span, sprintf('Name the case `%s` in UpperCamelCase.', $file->getText($name))];
                }
            }
        }
    }
}
