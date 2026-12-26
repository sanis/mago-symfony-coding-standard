<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `magic_constant_casing`: `__dir__` becomes `__DIR__`, and
 * `A::CLASS` becomes `A::class`. A method called `Class` keeps its casing.
 *
 * Ported from `MagicConstantCasingFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class MagicConstantCasingRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'magic_constant_casing';
    }

    protected function name(): string
    {
        return 'Magic constant casing';
    }

    protected function message(): string
    {
        return 'Write a magic constant in its own casing.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $constants = [T_LINE, T_FILE, T_DIR, T_FUNC_C, T_CLASS_C, T_METHOD_C, T_NS_C, T_TRAIT_C];
        // `__PROPERTY__` is a token of its own from PHP 8.4.
        if (defined('T_PROPERTY_C')) {
            $constants[] = (int) constant('T_PROPERTY_C');
        }

        foreach ($tokens->all as $index => $token) {
            $magic = $token->is($constants);
            if (!$magic && 'class' !== strtolower($token->text)) {
                continue;
            }

            $static = $tokens->is($tokens->previous($index), T_DOUBLE_COLON);
            // `A::__line__` is a constant of the class, and its name matters.
            if ($magic ? $static : !$static || $tokens->is($tokens->next($index), ord('('))) {
                continue;
            }

            $name = $magic ? strtoupper($token->text) : 'class';
            if ($name === $token->text) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, $name);

            yield $index => $rewrite;
        }
    }
}
