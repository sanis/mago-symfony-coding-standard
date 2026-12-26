<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/**
 * Whether a file gives a constant name a meaning of its own, with a `const`
 * outside classes or an import, so that the unqualified name may not reach the
 * global constant.
 */
final class ConstantNames
{
    private function __construct()
    {
    }

    public static function isTaken(Tokens $tokens, string $name): bool
    {
        $classes = new ClassBodies($tokens);
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_CONST) || $classes->isMember($index)) {
                continue;
            }

            $imports = $tokens->is($tokens->previous($index), T_USE);
            for ($i = $index + 1; isset($tokens->all[$i]) && !$tokens->is($i, ord(';'), T_CLOSE_TAG); ++$i) {
                if ($tokens->is($i, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED)) {
                    $parts = explode('\\', $tokens->all[$i]->text);
                    // `use const PHP_VERSION;` imports the global constant itself.
                    $itself =
                        $imports
                        && ltrim($tokens->all[$i]->text, '\\') === $name
                        && $tokens->is($tokens->previous($i), T_CONST, ord(','))
                        && !$tokens->is($tokens->next($i), T_AS);
                    if (end($parts) === $name && !$itself) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
