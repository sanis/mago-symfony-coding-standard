<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_useless_nullsafe_operator`: `$this?->` becomes `$this->`.
 *
 * Ported from `NoUselessNullsafeOperatorFixer` (MIT, see
 * THIRD_PARTY_NOTICES.md).
 */
final class NoUselessNullsafeOperatorRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'no_useless_nullsafe_operator';
    }

    protected function name(): string
    {
        return 'No useless nullsafe operator';
    }

    protected function message(): string
    {
        return '`$this` is never null, so `?->` is not needed on it.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_NULLSAFE_OBJECT_OPERATOR)) {
                continue;
            }

            $object = self::before($tokens, $index);
            if (null !== $object && $tokens->is($object, T_VARIABLE) && '$this' === strtolower($tokens->all[$object]->text)) {
                $rewrite = new Rewrite($tokens);
                $rewrite->replace($index, '->');

                yield $index => $rewrite;
            }
        }
    }
}
