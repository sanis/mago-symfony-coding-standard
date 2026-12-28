<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

use Sanis\MagoSymfony\CurrentFile;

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
        $classes = CurrentFile::classBodies($tokens);
        foreach ($tokens->all as $index => $token) {
            if ($classes->isMember($index)) {
                continue;
            }

            if ($token->is(T_CONST) && self::declares($tokens, $index, $name)) {
                return true;
            }

            // Not a closure's `use (...)`.
            if ($token->is(T_USE) && !$tokens->is($tokens->next($index), ord('(')) && self::importsAnother($tokens, $index, $name)) {
                return true;
            }
        }

        return false;
    }

    private static function declares(Tokens $tokens, int $const, string $name): bool
    {
        for ($i = $const + 1; isset($tokens->all[$i]) && !$tokens->is($i, ord(';'), T_CLOSE_TAG); ++$i) {
            if ($tokens->is($i, T_STRING) && $tokens->all[$i]->text === $name && $tokens->is($tokens->next($i), ord('='))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the `use` statement at `$use` imports another constant as `$name`.
     * `use const PHP_VERSION;` imports the global constant itself.
     */
    private static function importsAnother(Tokens $tokens, int $use, string $name): bool
    {
        $allConstants = $tokens->is($tokens->next($use), T_CONST);
        $constant = $allConstants;
        $grouped = false;
        // The path of one import, and its alias when it has one.
        $item = [];
        for ($i = $tokens->next($use); null !== $i; $i = $tokens->next($i)) {
            $ends = $tokens->is($i, ord(';'), T_CLOSE_TAG);
            if ($ends || $tokens->is($i, ord(','), ord('}'))) {
                if ($constant && [] !== $item) {
                    $parts = explode('\\', $item[count($item) - 1]);
                    if (end($parts) === $name && ($grouped || $item[0] !== $name)) {
                        return true;
                    }
                }

                if ($ends) {
                    break;
                }

                $constant = $allConstants;
                $item = [];
            } elseif ($tokens->is($i, ord('{'))) {
                $grouped = true;
                $item = [];
            } elseif ($tokens->is($i, T_CONST)) {
                $constant = true;
            } elseif ($tokens->is($i, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED)) {
                $item[] = ltrim($tokens->all[$i]->text, '\\');
            }
        }

        return false;
    }
}
