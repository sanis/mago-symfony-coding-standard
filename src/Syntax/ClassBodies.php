<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/**
 * Which tokens stand directly in the body of a class, interface, trait or enum,
 * named or anonymous: where `function` declares a method and `use` a trait.
 */
final class ClassBodies
{
    /** @var array<int, true> */
    private array $members = [];

    public function __construct(Tokens $tokens)
    {
        $bodies = [];
        $braces = [];
        foreach ($tokens->all as $index => $token) {
            if ($token->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM])) {
                $open = $this->bodyStart($tokens, $index);
                if (null !== $open) {
                    $bodies[$open] = true;
                }
            }

            if ($token->is([ord('{'), T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
                $braces[] = isset($bodies[$index]);
            } elseif (ord('}') === $token->id) {
                array_pop($braces);
            } elseif ([] !== $braces && $braces[array_key_last($braces)]) {
                $this->members[$index] = true;
            }
        }
    }

    public function isMember(int $index): bool
    {
        return isset($this->members[$index]);
    }

    private function bodyStart(Tokens $tokens, int $keyword): ?int
    {
        // `Foo::class` is not a declaration.
        if ($tokens->is($tokens->previous($keyword), T_DOUBLE_COLON)) {
            return null;
        }

        $from = $keyword;
        // The arguments of an anonymous class may hold braces of their own.
        $next = $tokens->next($keyword);
        if (null !== $next && '(' === $tokens->all[$next]->text) {
            $from = $tokens->blockEnd($next);
        }

        return null === $from ? null : $tokens->nextOf($from, '{');
    }
}
