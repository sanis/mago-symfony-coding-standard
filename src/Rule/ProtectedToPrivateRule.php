<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\ClassElements;
use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `protected_to_private`: makes protected members of an enum, and
 * of a `final` class that neither extends a class nor uses a trait, private.
 * A `final` member is left alone, as it cannot be private.
 *
 * Ported from `ProtectedToPrivateFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class ProtectedToPrivateRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'protected_to_private';
    }

    protected function name(): string
    {
        return 'Protected to private';
    }

    protected function message(): string
    {
        return 'Nothing can inherit this member, so make it `private`.';
    }

    private const KINDS = [ClassMember::METHOD, ClassMember::PROPERTY, ClassMember::PROMOTED_PROPERTY, ClassMember::CONSTANT];

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        foreach ((new ClassElements($tokens))->all as $class) {
            if (!$this->isCandidate($class)) {
                continue;
            }

            // Unlike upstream: a trait's constant has to keep the visibility the enum repeats.
            $traits = $class->has(ClassMember::TRAIT_USE);
            foreach ($class->members as $member) {
                if ($traits && ClassMember::CONSTANT === $member->kind) {
                    continue;
                }

                if (!in_array($member->kind, self::KINDS, true) || null !== $member->modifier('final')) {
                    continue;
                }

                $edits = [];
                foreach ($member->modifiers as $modifier) {
                    if ('protected' === $modifier->name || 'protected(set)' === $modifier->name) {
                        $edits[] = [$modifier->first, $modifier->last, 'private'.substr($modifier->name, strlen('protected'))];
                    }
                }

                if ([] !== $edits) {
                    yield [$edits[0][0], $edits];
                }
            }
        }
    }

    private function isCandidate(ClassLike $class): bool
    {
        if (T_ENUM === $class->kind) {
            return true;
        }

        return T_CLASS === $class->kind && $class->isFinal() && null === $class->extends && !$class->has(ClassMember::TRAIT_USE);
    }
}
