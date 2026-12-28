<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\PhpDoc\Declarations;
use Sanis\MagoSymfony\Syntax\AbstractReportRule;

/**
 * The docblock of a class, function or method is written over several lines.
 * Those of properties and constants, and inline `@var`, may stay on one.
 */
final class PhpdocOneLineRule extends AbstractReportRule
{
    protected function code(): string
    {
        return 'phpdoc_one_line';
    }

    protected function name(): string
    {
        return 'No one-line PHPDoc';
    }

    protected function description(): string
    {
        return 'Write the docblock of a class, method or function over several lines.';
    }

    protected function reports(SourceFile $file): iterable
    {
        $tokens = CurrentFile::tokens($file->contents);
        foreach ($tokens->all as $index => $token) {
            if ($token->is(T_DOC_COMMENT) && !str_contains($token->text, "\n") && null !== Declarations::after($tokens, $index)) {
                yield [self::span($tokens, $index), 'Write this docblock over several lines.'];
            }
        }
    }
}
