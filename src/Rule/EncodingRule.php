<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `encoding`: a file has no byte order mark.
 *
 * Ported from `EncodingFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class EncodingRule extends AbstractTokenRule
{
    private const BOM = "\xEF\xBB\xBF";

    protected function fixerName(): string
    {
        return 'encoding';
    }

    protected function name(): string
    {
        return 'Encoding';
    }

    protected function message(): string
    {
        return 'Save the file as UTF-8 without a byte order mark.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        if (!str_starts_with($file->contents, self::BOM)) {
            return;
        }

        $rewrite = new Rewrite($tokens);
        $rewrite->replace(0, substr($tokens->all[0]->text, strlen(self::BOM)));

        yield 0 => $rewrite;
    }
}
