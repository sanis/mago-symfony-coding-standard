<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

use Sanis\MagoSymfony\Syntax\Tokens;

/** The named classes, functions and methods that docblocks document. */
final class Declarations
{
    private function __construct()
    {
    }

    /**
     * The `class`, `interface`, `trait`, `enum` or `function` keyword of the
     * declaration a docblock is on; null where it is on anything else, such as
     * a property, a closure or an anonymous class.
     */
    public static function after(Tokens $tokens, int $docBlock): ?int
    {
        for ($i = $docBlock + 1, $count = count($tokens->all); $i < $count; ++$i) {
            if ($tokens->is($i, T_DOC_COMMENT)) {
                return null;
            }

            if ($tokens->is($i, T_ATTRIBUTE)) {
                $i = $tokens->blockEnd($i) ?? $count;
            } elseif (!$tokens->is($i, T_WHITESPACE, T_COMMENT, T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_FINAL, T_ABSTRACT, T_READONLY)) {
                break;
            }
        }

        if (!$tokens->is($i, T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM, T_FUNCTION)) {
            return null;
        }

        $name = $tokens->next($i);
        if ('&' === ($tokens->all[$name ?? -1]->text ?? null)) {
            $name = $tokens->next((int) $name);
        }

        // A closure has `(` where the name of a function would be. A method may
        // be named after a keyword.
        return 1 === preg_match('/^[A-Za-z_\x80-\xff]/', $tokens->all[$name ?? -1]->text ?? '') ? $i : null;
    }
}
