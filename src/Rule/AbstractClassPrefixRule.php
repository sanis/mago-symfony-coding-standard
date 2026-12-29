<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractReportRule;

final class AbstractClassPrefixRule extends AbstractReportRule
{
    protected function code(): string
    {
        return 'abstract_class_prefix';
    }

    protected function name(): string
    {
        return 'Abstract class prefix';
    }

    protected function description(): string
    {
        return 'Start abstract class names with `Abstract` unless they end in `TestCase`.';
    }

    protected function reports(SourceFile $file): iterable
    {
        foreach ($file->getNodes(NodeKind::Class_) as $class) {
            $abstract = false;
            foreach ($file->getChildren($class) as $child) {
                if (NodeKind::Modifier === $child->kind && 'abstract' === strtolower($file->getText($child))) {
                    $abstract = true;
                } elseif ($abstract && NodeKind::LocalIdentifier === $child->kind) {
                    $name = $file->getText($child);
                    if (!str_starts_with($name, 'Abstract') && !str_ends_with($name, 'TestCase')) {
                        yield [$child->span, $this->description()];
                    }
                }
            }
        }
    }
}
