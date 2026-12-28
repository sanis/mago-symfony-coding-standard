<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpUnit;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\AbstractReportRule;
use Sanis\MagoSymfony\Syntax\ClassElements;
use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * No `void` return type on methods in tests.
 *
 * A method that overrides one with `void` must keep it, so only methods that
 * surely override none are asked about, and none of a class that uses a trait:
 * its abstract methods bind even private ones.
 */
abstract class AbstractTestVoidReturnRule extends AbstractReportRule
{
    final protected function reports(SourceFile $file): iterable
    {
        $tokens = CurrentFile::tokens($file->contents);
        foreach ((new ClassElements($tokens))->all as $class) {
            $parent = null === $class->name ? null : TestCaseClasses::parent($file, $tokens, $class);
            if (null === $parent || $class->has(ClassMember::TRAIT_USE)) {
                continue;
            }

            foreach ($class->members as $member) {
                if (ClassMember::METHOD !== $member->kind) {
                    continue;
                }

                $type = $this->voidType($tokens, $member);
                if (null !== $type && $this->overridesNone($file, $tokens, $member, $class, $parent)) {
                    yield [self::span($tokens, $type), 'Leave out the `void` return type of a method in a test.'];
                }
            }
        }
    }

    /**
     * Whether the method is one of this rule that nothing makes `void`.
     *
     * @param string $parent the resolved name of the parent of its class
     */
    abstract protected function overridesNone(SourceFile $file, Tokens $tokens, ClassMember $method, ClassLike $class, string $parent): bool;

    /** The token of a `: void` return type. */
    private function voidType(Tokens $tokens, ClassMember $method): ?int
    {
        $open = $tokens->next((int) $method->nameIndex);
        $close = null === $open ? null : $tokens->blockEnd($open);
        $colon = null === $close ? null : $tokens->next($close);
        if (null === $colon || ':' !== $tokens->all[$colon]->text) {
            return null;
        }

        $type = $tokens->next($colon);

        return null !== $type && 'void' === strtolower($tokens->all[$type]->text) ? $type : null;
    }
}
