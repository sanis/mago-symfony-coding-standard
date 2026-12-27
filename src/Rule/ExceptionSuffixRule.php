<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractReportRule;

/**
 * Exceptions are suffixed `Exception`.
 *
 * A class is taken for an exception where its parent shows it: one of PHP's
 * own, or one that itself ends in `Exception`. Subclasses of `Error` are not.
 */
final class ExceptionSuffixRule extends AbstractReportRule
{
    /** The exceptions of PHP's own whose names do not end in `Exception`. */
    private const UNSUFFIXED = ['mysqli_sql_exception', 'SoapFault'];

    protected function code(): string
    {
        return 'exception_suffix';
    }

    protected function name(): string
    {
        return 'Exception suffix';
    }

    protected function description(): string
    {
        return 'End the name of an exception in `Exception`.';
    }

    protected function reports(SourceFile $file): iterable
    {
        foreach ($file->getNodes(NodeKind::Class_) as $class) {
            $name = null;
            $parent = null;
            foreach ($file->getChildren($class) as $child) {
                if (NodeKind::LocalIdentifier === $child->kind) {
                    $name = $child;
                } elseif (NodeKind::Extends === $child->kind) {
                    $identifier = $file->getFirstDescendant($child, NodeKind::Identifier);
                    $parent = null === $identifier ? null : $file->getResolvedName($identifier)->name ?? $file->getText($identifier);
                }
            }

            if (null === $name || null === $parent || str_ends_with($file->getText($name), 'Exception')) {
                continue;
            }

            $parent = ltrim($parent, '\\');
            if (str_ends_with($parent, 'Exception') || in_array($parent, self::UNSUFFIXED, true)) {
                yield [$name->span, 'End the name of an exception in `Exception`.'];
            }
        }
    }
}
