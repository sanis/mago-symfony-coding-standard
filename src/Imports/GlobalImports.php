<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Imports;

/** Where `global_namespace_import` acts, which `fully_qualified_strict_types` must know too. */
final class GlobalImports
{
    private function __construct()
    {
    }

    /**
     * Whether the file is one PHP-CS-Fixer's rule changes: PHP only, with one
     * namespace, which has a name.
     */
    public static function apply(Buffer $tokens): bool
    {
        $counts = [T_OPEN_TAG => 0, T_INLINE_HTML => 0, T_NAMESPACE => 0];
        for ($index = 0, $count = $tokens->count(); $index < $count; ++$index) {
            $id = $tokens->token($index)->id;
            $id = T_OPEN_TAG_WITH_ECHO === $id ? T_OPEN_TAG : $id;
            if (isset($counts[$id])) {
                ++$counts[$id];
            }
        }

        $isMonolithic =
            1 === $counts[T_OPEN_TAG]
            && (0 === $counts[T_INLINE_HTML] || 1 === $counts[T_INLINE_HTML] && 1 === preg_match('/^#!.+$/', $tokens->text(0)));

        return $isMonolithic && 1 === $counts[T_NAMESPACE] && '' !== Imports::namespaces($tokens)[0]->name;
    }

    public static function isGlobal(string $name): bool
    {
        return !str_contains(ltrim($name, '\\'), '\\');
    }
}
