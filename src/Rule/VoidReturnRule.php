<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Syntax\NodeKind;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpUnit\TestCaseClasses;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\FunctionBodies;
use Sanis\MagoSymfony\Syntax\Homoglyphs;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `void_return` with `fix_lambda` off: a function or method that
 * returns nothing is declared `: void`. Closures and arrow functions are left.
 *
 * Unlike PHP-CS-Fixer, it leaves the methods of test classes, which
 * `test_void_return` wants without the type, functions that return a reference,
 * and one that yields in the constructor arguments of an anonymous class.
 *
 * Ported from `VoidReturnFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class VoidReturnRule extends AbstractCodeRule
{
    /** `void` does not compile on these. */
    private const EXCLUDED = ['__clone', '__construct', '__debuginfo', '__destruct', '__isset', '__serialize', '__set_state', '__sleep', '__tostring'];

    protected function fixerName(): string
    {
        return 'void_return';
    }

    protected function name(): string
    {
        return 'Void return';
    }

    protected function message(): string
    {
        return 'Declare the `void` return type of a function that returns nothing.';
    }

    protected function isRisky(): bool
    {
        return true;
    }

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        if (!$tokens->parses) {
            return;
        }

        $tests = $this->testClasses($tokens, $context);
        $constructors = $this->oldConstructors($tokens);
        $anonymous = null;
        foreach ($tokens->all as $keyword => $token) {
            if (!$token->is(T_FUNCTION)) {
                continue;
            }

            $name = $tokens->next($keyword);
            // A closure has no name, and `use function` no parameters. Unlike
            // upstream, a name behind `&` is left: PHP deprecates returning a
            // reference from a `void` function.
            $open = null === $name ? null : $tokens->next($name);
            if (null === $open || in_array($tokens->all[$name]->text, ['(', '&'], true) || '(' !== $tokens->all[$open]->text) {
                continue;
            }

            // `no_homoglyph_names` may rename a look-alike in the same pass.
            $spelled = strtolower(Homoglyphs::ascii($tokens->all[$name]->text));
            if (in_array($spelled, self::EXCLUDED, true) || isset($constructors[$keyword]) || $this->isMethodOf($tokens, $keyword, $tests)) {
                continue;
            }

            $close = $tokens->blockEnd($open);
            $body = null === $close ? null : $tokens->next($close);
            if (null === $body) {
                continue;
            }

            if (';' === $tokens->all[$body]->text) {
                // Without a body, only the docblock tells.
                if (!in_array(['void'], $this->returnTags($tokens, $keyword), true)) {
                    continue;
                }
            } elseif ('{' === $tokens->all[$body]->text) {
                if ([] !== array_filter($this->returnTags($tokens, $keyword), static fn (array $types): bool => ['void'] !== $types)) {
                    continue;
                }

                $anonymous ??= $this->anonymousClassBodies($tokens, $context);
                if (!$this->returnsNothing($tokens, $body, $anonymous)) {
                    continue;
                }
            } else {
                // It has a return type.
                continue;
            }

            yield [$name, [[$close, $close, '): void']]];
        }
    }

    /** @return array<int, true> the `function` of each method `no_php4_constructor` may rename to `__construct` */
    private function oldConstructors(Tokens $tokens): array
    {
        $declarations = CurrentFile::declarations($tokens);
        $constructors = [];
        foreach (CurrentFile::classElements($tokens)->all as $class) {
            if (T_CLASS !== $class->kind || null === $class->name || null !== $declarations->namespaceAt($class->keyword)) {
                continue;
            }

            $className = strtolower(Homoglyphs::ascii($class->name));
            foreach ($class->members as $member) {
                if (ClassMember::METHOD === $member->kind && strtolower(Homoglyphs::ascii((string) $member->name)) === $className) {
                    $constructors[$member->keyword] = true;
                }
            }
        }

        return $constructors;
    }

    /** @return array<int, int> the braces around the body of each anonymous class */
    private function anonymousClassBodies(Tokens $tokens, LintContext $context): array
    {
        $nodes = CurrentFile::nodes($tokens, $context->file);
        $bodies = [];
        foreach ($nodes->of(NodeKind::AnonymousClass) as $class) {
            $open = FunctionBodies::classBody($tokens, $nodes, $class);
            if (null !== $open) {
                $bodies[$open] = $tokens->blockEnd($open) ?? $open;
            }
        }

        return $bodies;
    }

    /** @return list<array{int, int}> the braces around the body of each class that extends a test case */
    private function testClasses(Tokens $tokens, LintContext $context): array
    {
        $classes = [];
        foreach (CurrentFile::classElements($tokens)->all as $class) {
            if (null !== $class->name && null !== TestCaseClasses::parent($context->file, $tokens, $class)) {
                $classes[] = [$class->open, $class->close];
            }
        }

        return $classes;
    }

    /** @param list<array{int, int}> $classes */
    private function isMethodOf(Tokens $tokens, int $keyword, array $classes): bool
    {
        foreach ($classes as [$open, $close]) {
            if ($keyword > $open && $keyword < $close) {
                return true;
            }
        }

        return false;
    }

    /** @return list<list<string>> the types of each `@return` of the docblock of a function */
    private function returnTags(Tokens $tokens, int $keyword): array
    {
        for ($i = $keyword - 1; $i >= 0; --$i) {
            if ($tokens->is($i, T_WHITESPACE, T_ABSTRACT, T_FINAL, T_PRIVATE, T_PROTECTED, T_PUBLIC, T_STATIC)) {
                continue;
            }

            if (']' === $tokens->all[$i]->text) {
                $start = $tokens->blockStart($i);
                if ($tokens->is($start, T_ATTRIBUTE)) {
                    $i = (int) $start;

                    continue;
                }
            }

            break;
        }

        if ($i < 0 || !$tokens->is($i, T_DOC_COMMENT)) {
            return [];
        }

        $types = [];
        foreach ((new DocBlock($tokens->all[$i]->text))->getAnnotationsOfType(['return']) as $return) {
            $types[] = $return->getTypes();
        }

        return $types;
    }

    /**
     * Whether no `return` of the body has a value and nothing makes it a
     * generator, those of the closures and anonymous classes written in it aside.
     *
     * @param array<int, int> $classBodies the braces around the body of each anonymous class
     */
    private function returnsNothing(Tokens $tokens, int $body, array $classBodies): bool
    {
        $end = $tokens->blockEnd($body);
        if (null === $end) {
            return false;
        }

        for ($i = $body + 1; $i < $end; ++$i) {
            if (isset($classBodies[$i])) {
                $i = $classBodies[$i];
            } elseif ($tokens->is($i, T_FUNCTION)) {
                $next = $tokens->next($i);
                if (null !== $next && '&' === $tokens->all[$next]->text) {
                    $next = $tokens->next($next);
                }

                if (null !== $next && '(' === $tokens->all[$next]->text) {
                    $brace = $tokens->nextOf($next, '{');
                    $i = null === $brace ? $i : $tokens->blockEnd($brace) ?? $i;
                }
            } elseif ($tokens->is($i, T_YIELD, T_YIELD_FROM)) {
                return false;
            } elseif ($tokens->is($i, T_RETURN)) {
                $next = $tokens->next($i);
                if (null === $next || ';' !== $tokens->all[$next]->text) {
                    return false;
                }
            }
        }

        return true;
    }
}
