<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\AbstractReportRule;

/**
 * A comment about the license or the copyright comes before the code of a file.
 * Only its presence is checked, not its wording.
 *
 * A file without a namespace, class, interface, trait, enum or function, such as
 * a template, a configuration file or a script, is not reported.
 */
final class LicenseHeaderRule extends AbstractReportRule
{
    private const DECLARATIONS = [NodeKind::Namespace_, NodeKind::Class_, NodeKind::Interface, NodeKind::Trait, NodeKind::Enum, NodeKind::Function];

    protected function code(): string
    {
        return 'license_header';
    }

    protected function name(): string
    {
        return 'License header';
    }

    protected function description(): string
    {
        return 'Start a file with a comment about its license, before the namespace.';
    }

    protected function reports(SourceFile $file): iterable
    {
        if (!$this->declaresSomething($file)) {
            return;
        }

        $tokens = CurrentFile::tokens($file->contents);
        for ($i = 0, $count = count($tokens->all); $i < $count; ++$i) {
            if ($tokens->is($i, T_COMMENT, T_DOC_COMMENT)) {
                if (1 === preg_match('/licen[cs]e|copyright|\\(c\\)|©/i', $tokens->all[$i]->text)) {
                    return;
                }
            } elseif ($tokens->is($i, T_DECLARE)) {
                $open = $tokens->next($i);
                $i = null === $open ? $count : $tokens->blockEnd($open) ?? $count;
            } elseif (!$tokens->is($i, T_INLINE_HTML, T_OPEN_TAG, T_CLOSE_TAG, T_WHITESPACE, ord(';'))) {
                yield [self::span($tokens, $i), 'Add a license header before the code of this file.'];

                return;
            }
        }
    }

    private function declaresSomething(SourceFile $file): bool
    {
        foreach (self::DECLARATIONS as $kind) {
            if ([] !== $file->getNodes($kind)) {
                return true;
            }
        }

        return false;
    }
}
