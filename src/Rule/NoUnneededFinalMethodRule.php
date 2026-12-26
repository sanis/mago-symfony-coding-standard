<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\ClassElements;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_unneeded_final_method`: removes `final` from methods of
 * `final` classes and enums, and from private methods other than the constructor.
 *
 * Ported from `NoUnneededFinalMethodFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoUnneededFinalMethodRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'no_unneeded_final_method';
    }

    protected function name(): string
    {
        return 'No unneeded final method';
    }

    protected function message(): string
    {
        return 'Remove the `final` that nothing can override anyway.';
    }

    protected function isRisky(): bool
    {
        return true;
    }

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        $candidate = false;
        foreach ($tokens->all as $token) {
            $candidate = $candidate || $token->is([T_CLASS, T_ENUM]);
        }

        if (!$candidate) {
            return;
        }

        foreach ((new ClassElements($tokens))->all as $class) {
            foreach ($class->members as $member) {
                $final = ClassMember::METHOD === $member->kind ? $member->modifier('final') : null;
                if (null === $final) {
                    continue;
                }

                $unneeded =
                    T_ENUM === $class->kind
                    || $class->isFinal()
                    || null !== $member->modifier('private') && 0 !== strcasecmp((string) $member->name, '__construct');
                if ($unneeded) {
                    $last = $tokens->is($final->last + 1, T_WHITESPACE) ? $final->last + 1 : $final->last;

                    yield [$final->first, [[$final->first, $last, '']]];
                }
            }
        }
    }
}
