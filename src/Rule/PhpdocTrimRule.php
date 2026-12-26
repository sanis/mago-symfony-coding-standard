<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_trim`: a docblock starts and ends with content.
 *
 * Ported from `PhpdocTrimFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocTrimRule extends AbstractDocBlockRule
{
    protected function fixerName(): string
    {
        return 'phpdoc_trim';
    }

    protected function name(): string
    {
        return 'PHPDoc trim';
    }

    protected function message(): string
    {
        return 'Remove the blank lines at the start and end of the docblock.';
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        $docBlock = Preg::replace(
            '~
                (^/\*\*)            # DocComment begin
                (?:
                    \R\h*(?:\*\h*)? # lines without useful content
                    (?!\R\h*\*/)    # not followed by a DocComment end
                )+
                (\R\h*(?:\*\h*)?\S) # first line with useful content
            ~x',
            '$1$2',
            $docBlock,
        );

        return Preg::replace(
            '~
                (\R\h*(?:\*\h*)?\S.*?) # last line with useful content
                (?:
                    (?<!/\*\*)         # not preceded by a DocComment start
                    \R\h*(?:\*\h*)?    # lines without useful content
                )+
                (\R\h*\*/$)            # DocComment end
            ~x',
            '$1$2',
            $docBlock,
        );
    }
}
