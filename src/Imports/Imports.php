<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Imports;

/**
 * The namespaces and imports of a {@see Buffer}.
 *
 * Ported from PHP-CS-Fixer's `NamespacesAnalyzer`, `NamespaceUsesAnalyzer` and
 * `TokensAnalyzer::getImportUseIndexes()` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class Imports
{
    private function __construct()
    {
    }

    /** @return list<NamespaceScope> */
    public static function namespaces(Buffer $tokens): array
    {
        $namespaces = [];
        for ($index = 1, $count = $tokens->count(); $index < $count; ++$index) {
            if (!$tokens->is($index, T_NAMESPACE)) {
                continue;
            }

            $end = $tokens->nextOf($index, ';', '{');
            if (null === $end) {
                break;
            }

            if ('{' === $tokens->text($end)) {
                $scopeEnd = $tokens->blockEnd($end);
            } else {
                $scopeEnd = ($tokens->nextOf($end, T_NAMESPACE) ?? $count) - 1;
            }

            $namespaces[] = new NamespaceScope(trim($tokens->partialCode($index + 1, $end - 1)), $index, $scopeEnd);
            $index = $scopeEnd;
        }

        if ([] === $namespaces) {
            $start = $tokens->is(0, T_INLINE_HTML) ? 1 : 0;
            $namespaces[] = new NamespaceScope('', $start, $tokens->count() - 1);
        }

        return $namespaces;
    }

    /** @return list<int> the `use` of every import */
    public static function indexes(Buffer $tokens): array
    {
        $indexes = [];
        for ($index = 0, $count = $tokens->count(); $index < $count; ++$index) {
            if ($tokens->is($index, T_USE) && $tokens->hasRole($index, 'import')) {
                $indexes[] = $index;
            }
        }

        return $indexes;
    }

    /**
     * Every imported name, one by one, those of lists and groups included.
     *
     * @return list<Import>
     */
    public static function declarations(Buffer $tokens): array
    {
        $imports = [];
        foreach (self::indexes($tokens) as $index) {
            $end = $tokens->nextOf($index, ';', T_CLOSE_TAG);
            if (null !== $end) {
                array_push($imports, ...self::parse($tokens, $index, $end));
            }
        }

        return $imports;
    }

    /** @return list<Import> */
    private static function parse(Buffer $tokens, int $start, int $end): array
    {
        $type = self::type($tokens, $tokens->next($start), Import::CLASSLIKE);
        $potential = $tokens->nextOf($start, ',', '{');
        $multi = null !== $potential && $potential < $end;
        $index = $tokens->nextOf($start, T_STRING, T_NS_SEPARATOR);
        $imports = [];

        while (null !== $index && $index <= $end) {
            [$fullName, $shortName, $aliased, $after] = self::name($tokens, $index);
            if (null === $after) {
                break;
            }

            if ($tokens->hasRole($after, 'group-open')) {
                $groupEnd = min($tokens->blockEnd($after), $end);
                for ($group = $after; $group < $groupEnd;) {
                    $chunk = (int) $tokens->next($group);
                    if ($tokens->hasRole($chunk, 'group-close')) {
                        break;
                    }

                    [$part, $partShort, $partAliased, $partAfter] = self::name($tokens, $chunk);
                    if (null === $partAfter) {
                        break;
                    }

                    $imports[] = new Import(self::type($tokens, $chunk, $type), $fullName.$part, $partShort, $partAliased, true, $start, $end, $chunk, (int) $tokens->previous($partAfter));
                    $group = $partAfter;
                }

                $index = $group;
            } elseif ($tokens->is($after, ',', ';', T_CLOSE_TAG)) {
                $previous = (int) $tokens->previous($after);
                if (!$tokens->hasRole($previous, 'group-close')) {
                    $imports[] = new Import($type, $fullName, $shortName, $aliased, $multi, $start, $end, $multi ? $index : null, $multi ? $previous : null);
                }

                $index = $after;
            }

            $index = $tokens->next($index);
        }

        return $imports;
    }

    /** What the `function` or `const` at `$keyword` imports, or `$otherwise` without one. */
    private static function type(Buffer $tokens, ?int $keyword, string $otherwise): string
    {
        return match (true) {
            $tokens->hasRole($keyword, 'function-import') => Import::FUNCTION,
            $tokens->hasRole($keyword, 'const-import') => Import::CONSTANT,
            default => $otherwise,
        };
    }

    /** @return array{string, string, bool, int|null} full name, short name, whether aliased, and the token after it */
    private static function name(Buffer $tokens, ?int $index): array
    {
        $fullName = '';
        $shortName = '';
        $aliased = false;
        while (null !== $index) {
            if ($tokens->is($index, T_STRING)) {
                $shortName = $tokens->text($index);
                $fullName .= $aliased ? '' : $shortName;
            } elseif ($tokens->is($index, T_NS_SEPARATOR)) {
                $fullName .= '\\';
            } elseif ($tokens->is($index, T_AS)) {
                $aliased = true;
            } elseif ($tokens->is($index, ',', ';', T_CLOSE_TAG) || $tokens->hasRole($index, 'group-open', 'group-close')) {
                break;
            }

            $index = $tokens->next($index);
        }

        return [$fullName, $shortName, $aliased, $index];
    }
}
