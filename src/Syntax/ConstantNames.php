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

            for ($i = $index + 1; isset($tokens->all[$i]) && !$tokens->is($i, ord(';'), T_CLOSE_TAG); ++$i) {
                if ($tokens->is($i, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED)) {
                    $parts = explode('\\', $tokens->all[$i]->text);
                    if (end($parts) === $name) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
