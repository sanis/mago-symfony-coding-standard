<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\ClassElements;
use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Declarations;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_php4_constructor`: in the global namespace, turns a method
 * named like its class into `__construct`, and calls to the parent's old-style
 * constructor into `parent::__construct()`.
 *
 * Ported from `NoPhp4ConstructorFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoPhp4ConstructorRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'no_php4_constructor';
    }

    protected function name(): string
    {
        return 'No PHP4 constructor';
    }

    protected function message(): string
    {
        return 'Name the constructor `__construct`.';
    }

    protected function isRisky(): bool
    {
        return true;
    }

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        $declarations = new Declarations($tokens);
        $classes = (new ClassElements($tokens))->all;
        $calling = [];
        $kept = [];
        foreach ($classes as $class) {
            // In a namespace such a method is no constructor.
            if (T_CLASS !== $class->kind || null === $class->name || null !== $declarations->namespaceAt($class->keyword)) {
                continue;
            }

            $nested = [];
            foreach ($classes as $other) {
                if ($other->keyword > $class->open && $other->close < $class->close) {
                    $nested[] = [$other->open, $other->close];
                }
            }

            $changes = iterator_to_array($this->constructor($tokens, $class, $class->name, $nested), false);
            if ([] === $changes && null !== $class->method($class->name)) {
                $kept[] = strtolower($class->name);
            }

            yield from $changes;
            $calling[] = [$class, $nested];
        }

        foreach ($calling as [$class, $nested]) {
            yield from $this->parentCalls($tokens, $class, $nested, $kept);
        }
    }

    /**
     * @param list<array{int, int}> $nested the bodies of the classes inside, whose calls are their own
     *
     * @return \Generator<array{int, non-empty-list<array{int, int, string}>}>
     */
    private function constructor(Tokens $tokens, ClassLike $class, string $name, array $nested): \Generator
    {
        $old = $this->function($tokens, $class, $name);
        if (null === $old || null === $old->nameIndex || null !== $old->modifier('abstract', 'static')) {
            return;
        }

        $rename = [$old->nameIndex, $old->nameIndex, '__construct'];
        $new = $this->function($tokens, $class, '__construct');
        $parameters = (int) $tokens->next($old->nameIndex);
        $typed = $tokens->is($tokens->next((int) $tokens->blockEnd($parameters)), ':');
        if (null === $new) {
            if ($typed) {
                return;
            }

            $edits = [$rename];
            foreach ($this->calls($tokens, $this->body($tokens, $old), $old->end, $nested, '$this', '__construct') as [$object, $operator]) {
                // Upstream's tests keep a `?->` call as it is.
                if ($tokens->is($operator, T_NULLSAFE_OBJECT_OPERATOR)) {
                    continue;
                }

                // Unlike upstream: without a parent, `parent::` does not compile.
                if (null === $class->extends) {
                    return;
                }

                $edits[] = [$object, $object, 'parent'];
                $edits[] = [$operator, $operator, '::'];
            }

            yield [$old->nameIndex, $edits];

            return;
        }

        $arguments = $this->arguments($tokens, $old);
        if ($this->onlyCalls($tokens, $old, '__construct', $arguments)) {
            yield [$old->nameIndex, [$this->removal($tokens, $old)]];
        } elseif (!$typed && !$tokens->is($new->first, T_ATTRIBUTE) && $this->onlyCalls($tokens, $new, $name, $arguments) && $this->takesTheSame($tokens, $old, $new)) {
            yield [$old->nameIndex, [$this->removal($tokens, $new), $rename]];
        }
    }

    /**
     * A call of the parent's constructor by the parent's name.
     *
     * @param list<array{int, int}> $nested
     * @param list<string>          $kept   the classes whose old-style constructor stays
     *
     * @return iterable<array{int, non-empty-list<array{int, int, string}>}>
     */
    private function parentCalls(Tokens $tokens, ClassLike $class, array $nested, array $kept): iterable
    {
        if (null === $class->extends || !$tokens->is($class->extends, T_STRING)) {
            return;
        }

        $parent = $tokens->all[$class->extends]->text;
        if (\in_array(strtolower($parent), $kept, true)) {
            return;
        }

        foreach (['parent', $parent] as $scope) {
            foreach ($this->calls($tokens, $class->open, $class->close, $nested, $scope, $parent, static: true) as [$object, , $method]) {
                yield [$method, [[$object, $object, 'parent'], [$method, $method, '__construct']]];
            }
        }

        // Unlike upstream, a method of the class's own by that name stays called.
        if (null !== $class->method($parent)) {
            return;
        }

        foreach ($this->calls($tokens, $class->open, $class->close, $nested, '$this', $parent) as [$object, $operator, $method]) {
            yield [$method, [[$object, $object, 'parent'], [$operator, $operator, '::'], [$method, $method, '__construct']]];
        }
    }

    /** The method of that name, not returning by reference. */
    private function function(Tokens $tokens, ClassLike $class, string $name): ?ClassMember
    {
        $method = $class->method($name);

        return null !== $method && $tokens->next($method->keyword) === $method->nameIndex ? $method : null;
    }

    /**
     * The calls `$scope->name(` or, when static, `scope::name(`, in any case.
     *
     * @param list<array{int, int}> $nested
     *
     * @return iterable<array{int, int, int}> the scope, the operator and the name
     */
    private function calls(Tokens $tokens, int $from, int $to, array $nested, string $scope, string $name, bool $static = false): iterable
    {
        for ($i = $from; $i < $to; ++$i) {
            foreach ($nested as [$open, $close]) {
                if ($i > $open && $i < $close) {
                    continue 2;
                }
            }

            if (0 !== strcasecmp($tokens->all[$i]->text, $scope)) {
                continue;
            }

            $operator = $tokens->next($i);
            $method = null === $operator ? null : $tokens->next($operator);
            $open = null === $method ? null : $tokens->next($method);
            if (null === $operator || null === $method || null === $open || '(' !== $tokens->all[$open]->text) {
                continue;
            }

            $matches = $static ? $tokens->is($operator, T_DOUBLE_COLON) : $tokens->is($operator, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR);
            if ($matches && 0 === strcasecmp($tokens->all[$method]->text, $name)) {
                yield [$i, $operator, $method];
            }
        }
    }

    /** The `{` of a method's body, or its end when it has none. */
    private function body(Tokens $tokens, ClassMember $method): int
    {
        $open = $tokens->next((int) $method->nameIndex);
        $close = null === $open ? null : $tokens->blockEnd($open);
        $body = null === $close ? null : $tokens->nextOf($close, '{');

        return null === $body || $body > $method->end ? $method->end : $body;
    }

    /** Whether both declare one parameter list, and none that collects arguments. */
    private function takesTheSame(Tokens $tokens, ClassMember $old, ClassMember $new): bool
    {
        $parameters = $this->parameters($tokens, $old);

        return $parameters === $this->parameters($tokens, $new) && !\in_array('...', $parameters, true);
    }

    /** @return list<string> the code from `(` to `)` of the signature */
    private function parameters(Tokens $tokens, ClassMember $method): array
    {
        $code = [];
        $open = (int) $tokens->next((int) $method->nameIndex);
        for ($i = $open, $close = (int) $tokens->blockEnd($open); $i <= $close; ++$i) {
            if (!$tokens->all[$i]->isIgnorable()) {
                $code[] = $tokens->all[$i]->text;
            }
        }

        return $code;
    }

    /** @return list<string> the variables of the signature, in order */
    private function arguments(Tokens $tokens, ClassMember $method): array
    {
        $arguments = [];
        for ($i = $method->keyword, $body = $this->body($tokens, $method); $i < $body; ++$i) {
            if ($tokens->is($i, T_VARIABLE)) {
                $arguments[] = $tokens->all[$i]->text;
            }
        }

        return $arguments;
    }

    /**
     * Whether the body is one call of `$this->$name()` with the arguments as
     * they came in. Unlike upstream, the call may not be one statement of more.
     *
     * @param list<string> $arguments
     */
    private function onlyCalls(Tokens $tokens, ClassMember $method, string $name, array $arguments): bool
    {
        $code = [];
        for ($i = $this->body($tokens, $method); $i <= $method->end; ++$i) {
            $token = $tokens->all[$i];
            if (!$token->isIgnorable()) {
                $code[] = $token->is(T_NULLSAFE_OBJECT_OPERATOR) ? '->' : $token->text;
            }
        }

        if (!isset($code[3]) || 0 !== strcasecmp($code[3], $name)) {
            return false;
        }

        $code[3] = $name;
        $list = [];
        foreach ($arguments as $argument) {
            array_push($list, ',', $argument);
        }

        return ['{', '$this', '->', $name, '(', ...array_slice($list, 1), ')', ';', '}'] === $code;
    }

    /**
     * The method with its comments and the whitespace in front of it.
     *
     * @return array{int, int, string}
     */
    private function removal(Tokens $tokens, ClassMember $method): array
    {
        return [(int) $tokens->previous($method->first) + 1, $method->end, ''];
    }
}
