<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\ClassElements;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `modern_serialization_methods`: renames `__sleep` to
 * `__serialize` and `__wakeup` to `__unserialize`, unless the class already has
 * the new one. A `__wakeup` with parameters is left alone.
 *
 * Ported from `ModernSerializationMethodsFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class ModernSerializationMethodsRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'modern_serialization_methods';
    }

    protected function name(): string
    {
        return 'Modern serialization methods';
    }

    protected function message(): string
    {
        return 'Use `__serialize` and `__unserialize` instead of `__sleep` and `__wakeup`.';
    }

    protected function isRisky(): bool
    {
        return true;
    }

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        foreach ((new ClassElements($tokens))->all as $class) {
            foreach ($class->members as $member) {
                $name = $member->nameIndex;
                // A method returning by reference is not matched upstream either.
                if (ClassMember::METHOD !== $member->kind || null === $name || $tokens->next($member->keyword) !== $name) {
                    continue;
                }

                if ('__sleep' === $member->name && null === $class->method('__serialize')) {
                    yield [$name, [[$name, $name, '__serialize']]];
                }

                $open = $tokens->next($name);
                if ('__wakeup' === $member->name && null !== $open && null === $class->method('__unserialize') && ')' === $tokens->all[$tokens->next($open) ?? $open]->text) {
                    yield [$name, [[$name, $name, '__unserialize'], [$open, $open, '(array $data']]];
                }
            }
        }
    }
}
