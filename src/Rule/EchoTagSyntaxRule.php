<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `echo_tag_syntax` with `format: long`: `<?=` is written
 * `<?php echo`.
 *
 * Ported from `EchoTagSyntaxFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class EchoTagSyntaxRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'echo_tag_syntax';
    }

    protected function name(): string
    {
        return 'Echo tag syntax';
    }

    protected function message(): string
    {
        return 'Write `<?php echo` instead of `<?=`.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_OPEN_TAG_WITH_ECHO)) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, $tokens->is($index + 1, T_WHITESPACE) ? '<?php echo' : '<?php echo ');

            yield $index => $rewrite;
        }
    }
}
