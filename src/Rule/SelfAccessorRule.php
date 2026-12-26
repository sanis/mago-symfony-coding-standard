<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Syntax\NodeKind;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\ClassElements;
use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\Declarations;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `self_accessor`: inside a class or interface, writes its own
 * name as `self` after `new` and `instanceof`, before `::` and in method
 * signatures. Closures, arrow functions, anonymous classes and functions
 * declared inside a method are left alone: `self` may mean another class there.
 *
 * Ported from `SelfAccessorFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class SelfAccessorRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'self_accessor';
    }

    protected function name(): string
    {
        return 'Self accessor';
    }

    protected function message(): string
    {
        return 'Use `self` instead of the name of the class itself.';
    }

    protected function isRisky(): bool
    {
        return true;
    }

    private const SCOPES = [NodeKind::Closure, NodeKind::ArrowFunction, NodeKind::AnonymousClass, NodeKind::Function];

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        $classes = (new ClassElements($tokens))->all;
        if ([] === $classes) {
            return;
        }

        $skipped = [];
        foreach (self::SCOPES as $kind) {
            foreach ($context->file->getNodes($kind) as $node) {
                $skipped[] = [$node->span->start, $node->span->end];
            }
        }

        $declarations = new Declarations($tokens);
        foreach ($classes as $class) {
            if (null === $class->name || T_CLASS !== $class->kind && T_INTERFACE !== $class->kind) {
                continue;
            }

            // A scope around the class does not change what `self` means in it.
            $open = $tokens->all[$class->open]->pos;
            $inside = array_values(array_filter($skipped, static fn (array $span): bool => $span[0] > $open));

            $namespace = $declarations->namespaceAt($class->keyword);
            yield from $this->occurrences($tokens, $class, $namespace, $inside);
        }
    }

    /**
     * @param list<array{int, int}> $skipped start and end offsets
     *
     * @return iterable<array{int, non-empty-list<array{int, int, string}>}>
     */
    private function occurrences(Tokens $tokens, ClassLike $class, ?string $namespace, array $skipped): iterable
    {
        $name = (string) $class->name;
        $qualified = '\\'.(null === $namespace ? '' : $namespace.'\\').$name;
        $signatureEnd = -1;
        $valueEnd = -1;

        for ($i = $class->open + 1; $i < $class->close; ++$i) {
            $token = $tokens->all[$i];
            foreach ($skipped as [$start, $end]) {
                if ($token->pos >= $start && $token->pos < $end) {
                    continue 2;
                }
            }

            if ($token->is(T_FUNCTION)) {
                $open = $tokens->nextOf($i, '(');
                $close = null === $open ? null : $tokens->blockEnd($open);
                if (null !== $open && null !== $close) {
                    $signatureEnd = $this->bodyStart($tokens, $close);
                    $i = $open - 1;
                }

                continue;
            }

            if ($i < $signatureEnd) {
                if ('#[' === $token->text) {
                    $valueEnd = max($valueEnd, (int) $tokens->blockEnd($i));
                } elseif ('=' === $token->text) {
                    $valueEnd = max($valueEnd, $this->defaultEnd($tokens, $i));
                }
            }

            $matches =
                $token->is(T_STRING) && 0 === strcasecmp($token->text, $name)
                || $token->is(T_NAME_FULLY_QUALIFIED) && 0 === strcasecmp($token->text, $qualified);
            $previous = $tokens->previous($i);
            $next = $tokens->next($i);
            if (!$matches || null === $previous || null === $next) {
                continue;
            }

            if ($tokens->is($previous, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON)) {
                continue;
            }

            // Unlike upstream, a name in a signature also has to stand where a
            // type does, not where a constant of the same name would.
            $isType =
                $i < $signatureEnd
                && $i > $valueEnd
                && in_array($tokens->all[$previous]->text, ['(', ',', '?', '|', ':'], true)
                && ($tokens->is($next, T_VARIABLE) || in_array($tokens->all[$next]->text, ['&', '...', '|', '{', ';'], true));
            if (!$isType && !$tokens->is($previous, T_INSTANCEOF, T_NEW) && !$tokens->is($next, T_DOUBLE_COLON)) {
                continue;
            }

            yield [$i, [[$i, $i, 'self']]];
        }
    }

    /** The `,` or `)` that ends a parameter's default value. */
    private function defaultEnd(Tokens $tokens, int $equals): int
    {
        for ($i = $equals + 1, $count = count($tokens->all); $i < $count; ++$i) {
            $text = $tokens->all[$i]->text;
            if (',' === $text || ')' === $text) {
                return $i;
            }

            if (in_array($text, ['(', '[', '#[', '{'], true)) {
                $i = $tokens->blockEnd($i) ?? $count;
            }
        }

        return $equals;
    }

    /** The `{` or `;` after the parameters and return type. */
    private function bodyStart(Tokens $tokens, int $parametersEnd): int
    {
        $i = $tokens->next($parametersEnd);
        while (null !== $i && '{' !== $tokens->all[$i]->text && ';' !== $tokens->all[$i]->text) {
            $i = $tokens->next($i);
        }

        return $i ?? $parametersEnd;
    }
}
