<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `magic_method_casing`: `__TOSTRING()` becomes `__toString()`,
 * where a method is declared or called. `new $a->__GET()` reads a property and
 * is left alone.
 *
 * Ported from `MagicMethodCasingFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class MagicMethodCasingRule extends AbstractTokenRule
{
    private const NAMES = [
        '__call' => '__call',
        '__callstatic' => '__callStatic',
        '__clone' => '__clone',
        '__construct' => '__construct',
        '__debuginfo' => '__debugInfo',
        '__destruct' => '__destruct',
        '__get' => '__get',
        '__invoke' => '__invoke',
        '__isset' => '__isset',
        '__serialize' => '__serialize',
        '__set' => '__set',
        '__set_state' => '__set_state',
        '__sleep' => '__sleep',
        '__tostring' => '__toString',
        '__unserialize' => '__unserialize',
        '__unset' => '__unset',
        '__wakeup' => '__wakeup',
    ];

    protected function fixerName(): string
    {
        return 'magic_method_casing';
    }

    protected function name(): string
    {
        return 'Magic method casing';
    }

    protected function message(): string
    {
        return 'Write the name of a magic method in its own casing.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = CurrentFile::nodes($tokens, $file);
        $kinds = [NodeKind::Method, NodeKind::MethodCall, NodeKind::NullSafeMethodCall, NodeKind::MethodPartialApplication, NodeKind::StaticMethodCall, NodeKind::StaticMethodPartialApplication];
        foreach ($nodes->of(...$kinds) as $node) {
            $declaration = NodeKind::Method === $node->kind;
            $holder = $declaration ? $node : $nodes->child($node, NodeKind::ClassLikeMemberSelector);
            $identifier = null === $holder ? null : $nodes->child($holder, NodeKind::LocalIdentifier);
            $index = null === $identifier ? null : $nodes->first($identifier);
            if (null === $index) {
                continue;
            }

            $text = $tokens->all[$index]->text;
            $lower = strtolower($text);
            $name = self::NAMES[$lower] ?? null;
            if (null === $name || $name === $text || !$tokens->is($tokens->next($index), ord('('))) {
                continue;
            }

            // As PHP-CS-Fixer, which leaves `function &__get` and most static calls.
            if ($declaration && !$tokens->is($tokens->previous($index), T_FUNCTION)) {
                continue;
            }

            if (
                (
                    NodeKind::StaticMethodCall === $node->kind
                    || NodeKind::StaticMethodPartialApplication === $node->kind
                )
                && '__callstatic' !== $lower
                && '__set_state' !== $lower
            ) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, $name);

            yield $index => $rewrite;
        }
    }
}
