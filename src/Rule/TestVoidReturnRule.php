<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Span;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\PhpUnit\AbstractTestVoidReturnRule;
use Sanis\MagoSymfony\PhpUnit\TestClasses;
use Sanis\MagoSymfony\PhpUnit\TestMethods;
use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * The test methods of a class whose parent is known to declare none, and which
 * implements no interface.
 */
final class TestVoidReturnRule extends AbstractTestVoidReturnRule
{
    private const BASES = [
        'PHPUnit\Framework\TestCase',
        'Symfony\Bundle\FrameworkBundle\Test\KernelTestCase',
        'Symfony\Bundle\FrameworkBundle\Test\WebTestCase',
    ];

    protected function code(): string
    {
        return 'test_void_return';
    }

    protected function name(): string
    {
        return 'No void return type on test methods';
    }

    protected function description(): string
    {
        return 'Do not add the `void` return type to test methods.';
    }

    protected function overridesNone(SourceFile $file, Tokens $tokens, ClassMember $method, ClassLike $class, string $parent): bool
    {
        if (!in_array($parent, self::BASES, true) || $this->implements($tokens, $class) || null !== $method->modifier('private', 'protected')) {
            return false;
        }

        $attributes = [];
        for ($i = $method->first; $i < $method->keyword; ++$i) {
            if ('(' === $tokens->all[$i]->text) {
                $i = $tokens->blockEnd($i) ?? $method->keyword;
            } elseif ($tokens->is($i, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED)) {
                $token = $tokens->all[$i];
                $resolved = $file->getResolvedName(new Span($token->pos, $token->pos + strlen($token->text)));
                $attributes[] = ltrim($resolved->name ?? $token->text, '\\');
            }
        }

        // `#[Override]` and a call of `parent::` of the same name say there is one.
        if (in_array('Override', $attributes, true)) {
            return false;
        }

        $name = (string) $method->name;
        for ($i = $method->keyword; $i < $method->end; ++$i) {
            $object = $tokens->is($i, T_DOUBLE_COLON) ? $tokens->previous($i) : null;
            $called = null === $object ? null : $tokens->next($i);
            if (null !== $called && 'parent' === strtolower($tokens->all[(int) $object]->text) && 0 === strcasecmp($tokens->all[$called]->text, $name)) {
                return false;
            }
        }

        return (
            str_starts_with($name, 'test')
                || in_array('PHPUnit\Framework\Attributes\Test', $attributes, true)
                || TestMethods::isTagged($tokens, TestClasses::docBlock($tokens, $method->keyword))
        );
    }

    /** An interface may declare the method `void`. */
    private function implements(Tokens $tokens, ClassLike $class): bool
    {
        for ($i = $class->keyword; $i < $class->open; ++$i) {
            if ($tokens->is($i, T_IMPLEMENTS)) {
                return true;
            }
        }

        return false;
    }
}
