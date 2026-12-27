<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\PhpUnit\AbstractTestVoidReturnRule;
use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * The private methods of a test, which override nothing. Off in the preset:
 * Symfony's own tests often type them `void`.
 */
final class TestHelperVoidReturnRule extends AbstractTestVoidReturnRule
{
    protected function code(): string
    {
        return 'test_helper_void_return';
    }

    protected function name(): string
    {
        return 'No void return type on test helpers';
    }

    protected function description(): string
    {
        return 'Do not add the `void` return type to private methods in tests.';
    }

    protected function overridesNone(SourceFile $file, Tokens $tokens, ClassMember $method, ClassLike $class, string $parent): bool
    {
        return null !== $method->modifier('private');
    }
}
