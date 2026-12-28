<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Imports;

use Sanis\MagoSymfony\PhpDoc\AnnotationTypes;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\PhpDoc\TypeExpression;
use Sanis\MagoSymfony\PhpDoc\TypeNode;
use Sanis\MagoSymfony\Rewrite\Token;

/**
 * The shortened names of one namespace.
 *
 * Ported from PHP-CS-Fixer's `FullyQualifiedStrictTypesFixer` (MIT, see
 * THIRD_PARTY_NOTICES.md).
 */
final class Shortener
{
    private const PHPDOC_TAGS = [
        'param',
        'phpstan-param',
        'phpstan-property',
        'phpstan-property-read',
        'phpstan-property-write',
        'phpstan-return',
        'phpstan-var',
        'property',
        'property-read',
        'property-write',
        'psalm-param',
        'psalm-property',
        'psalm-property-read',
        'psalm-property-write',
        'psalm-return',
        'psalm-var',
        'return',
        'see',
        'throws',
        'var',
    ];

    private const REGEX_CLASS = '(?:\\\\?+'.TypeExpression::REGEX_IDENTIFIER.'(\\\\'.TypeExpression::REGEX_IDENTIFIER.')*+)';

    private const NAME_PARTS = [T_STRING, T_NS_SEPARATOR];

    /** @var array<string, string> imported name, by lowercased short name */
    private array $nameByShortName = [];

    /** @var array<string, string> short name, by imported name with its last part lowercased */
    private array $shortNameByNormalizedName = [];

    /** @var array<int, array<string, true>> names declared by `@template` and the like, by brace level */
    private array $reserved = [];

    /** @var array<string, true> lowercased short names of the imports the current name went through */
    private array $used = [];

    private readonly Usages $usages;

    /**
     * @param array<string, string>                  $uses        short name by imported name
     * @param array<string, array{int, int, string}> $statements  an edit over each import, by lowercased short name
     * @param array<string, true>                    $backslashed lowercased global names that
     *                                                            `global_namespace_import` writes with a backslash
     * @param array<string, string>                  $aliases     imported name by lowercased short name, of
     *                                                            every import
     */
    public function __construct(
        private readonly Buffer $tokens,
        private readonly NamespaceScope $namespace,
        private readonly array $uses,
        private readonly array $statements,
        private readonly array $backslashed,
        private readonly array $aliases,
    ) {
        $this->usages = new Usages($tokens);
        foreach ($uses as $name => $shortName) {
            $this->nameByShortName[strtolower($shortName)] = $name;
            $this->shortNameByNormalizedName[$this->normalize($name)] = $shortName;
        }
    }

    /**
     * One issue for each name or docblock that changes.
     *
     * @return iterable<list<array{int, int, string}>>
     */
    public function issues(): iterable
    {
        $tokens = $this->tokens;
        $level = 0;
        for ($index = $this->namespace->start; $index <= $this->namespace->end && $index < $tokens->count(); ++$index) {
            $token = $tokens->token($index);
            if ($tokens->is($index, '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES)) {
                ++$level;
            } elseif ($tokens->is($index, '}')) {
                unset($this->reserved[$level]);
                --$level;
            } elseif (T_DOC_COMMENT === $token->id) {
                preg_match_all('/\*\h*@(?:psalm-|phpstan-)?(?:template(?:-covariant|-contravariant)?|(?:import-)?type)\h+('.TypeExpression::REGEX_IDENTIFIER.')(?!\S)/i', $token->text, $matches);
                foreach ($matches[1] as $name) {
                    $this->reserved[$level + 1][$name] = true;
                }

                yield from $this->docBlock($token);
            } elseif ($this->startsName($index)) {
                $edit = $this->name($index);
                if (null !== $edit) {
                    yield $edit;
                }
            }
        }
    }

    /** Whether a name PHP-CS-Fixer's rule looks at starts here. */
    private function startsName(int $index): bool
    {
        $tokens = $this->tokens;
        if (!$tokens->is($index, ...self::NAME_PARTS) || $tokens->is($index - 1, Buffer::NAMESPACE_OPERATOR, ...self::NAME_PARTS)) {
            return false;
        }

        $previous = $tokens->previous($index);
        $next = $tokens->next($this->nameEnd($index));
        // `$a->b::C` is a property.
        if ($tokens->is($next, T_DOUBLE_COLON, T_VARIABLE) && !$tokens->is($previous, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON)) {
            return true;
        }

        if ($tokens->hasRole($index, 'function-type', 'catch-type', 'attribute-name')) {
            return true;
        }

        if ($tokens->is($previous, T_INSTANCEOF, T_NEW) || $tokens->hasRole($previous, 'type-colon')) {
            return true;
        }

        if ($tokens->is($previous, T_USE)) {
            return $tokens->hasRole($previous, 'trait');
        }

        // An item of an `extends` or `implements` list.
        while (null !== $previous && $tokens->is($previous, ',', ...self::NAME_PARTS)) {
            $previous = $tokens->previous($previous);
        }

        return $tokens->is($previous, T_EXTENDS, T_IMPLEMENTS);
    }

    private function nameEnd(int $index): int
    {
        while ($this->tokens->is($index + 1, ...self::NAME_PARTS)) {
            ++$index;
        }

        return $index;
    }

    /** @return list<array{int, int, string}>|null */
    private function name(int $index): ?array
    {
        $end = $this->nameEnd($index);
        $name = $this->tokens->partialCode($index, $end);
        $this->used = [];
        $short = $this->shorten($name, $this->usages->isClassy($end));
        if (null === $short) {
            return null;
        }

        $start = (int) $this->tokens->token($index)->offset;
        $last = $this->tokens->token($end);

        return [[$start, (int) $last->offset + strlen($last->text), $short], ...$this->claims()];
    }

    /** @return iterable<list<array{int, int, string}>> */
    private function docBlock(Token $token): iterable
    {
        $this->used = [];
        $text = Preg::replaceCallback(
            '/([*{]\h*@)(\S+)(\h+)('.TypeExpression::REGEX_TYPES.')(?!(?!\})\S)/',
            // `@see bar()` names a function.
            fn (array $match): string => in_array($match[2], self::PHPDOC_TAGS, true) && !('see' === $match[2] && str_ends_with($match[4], '()'))
                ? $match[1].$match[2].$match[3].$this->types($match[4], str_starts_with($match[1], '*') && AnnotationTypes::takesType($match[2]))
                : $match[0],
            $token->text,
        );
        $text = Preg::replaceCallback(
            '/([*{]\h*)@see(\h+)('.self::REGEX_CLASS.')(::(?:\$\w+|\w+\(\)))(?!(?!\})\S)/',
            fn (array $match): string => $match[1].'@see'.$match[2].$this->types($match[3], false).$match[5],
            $text,
        );

        if ($text !== $token->text) {
            yield [[(int) $token->offset, (int) $token->offset + strlen($token->text), $text], ...$this->claims()];
        }
    }

    /** @return list<array{int, int, string}> */
    private function claims(): array
    {
        return array_values(array_column(array_intersect_key($this->statements, $this->used), null, 0));
    }

    private function types(string $types, bool $mayBeBackslashed): string
    {
        try {
            return (new TypeNode($types))->mapTypes(function (TypeNode $type, string $following) use ($mayBeBackslashed): TypeNode {
                $value = $type->toString();
                if ($type->isCompositeType() || 1 !== preg_match('/^'.self::REGEX_CLASS.'$/', $value) || 'min' === $value || 'max' === $value) {
                    return $type;
                }

                $short = $this->shorten($value, $mayBeBackslashed && 1 !== preg_match('/^\??:/', $following));

                return null === $short || $this->isDeclaredType($short) ? $type : new TypeNode($short);
            })->toString();
        } catch (\UnexpectedValueException) {
            // Text that only looks like a type, such as a description.
            return $types;
        }
    }

    /**
     * The name as it should be written, or `null` to leave it.
     *
     * @param bool $mayBeBackslashed whether `global_namespace_import` writes backslashes where the name is
     */
    private function shorten(string $name, bool $mayBeBackslashed): ?string
    {
        $resolved = $this->resolve($name);
        $short = $this->shortest($resolved);

        // `namespace\Foo` would mean something else.
        if ($short === $name || str_starts_with(strtolower($short), 'namespace\\')) {
            return null;
        }

        // `global_namespace_import` writes such a name with a leading backslash,
        // and shortening it again would undo that for ever.
        if ($mayBeBackslashed && str_starts_with($name, '\\') && $short === $resolved && isset($this->backslashed[strtolower($resolved)])) {
            return null;
        }

        return strtolower($this->meaning($short)) === strtolower($this->meaning($name)) ? $short : null;
    }

    /**
     * The fully qualified name PHP reads a name as, without the leading backslash.
     * Built-in types stand for themselves. `resource` is none to PHP, which
     * lets a class have that name.
     */
    private function meaning(string $name): string
    {
        if (str_starts_with($name, '\\')) {
            return substr($name, 1);
        }

        if (Usages::isReservedType($name) && 'resource' !== strtolower($name)) {
            return $name;
        }

        $parts = explode('\\', $name, 2);
        $first = strtolower($parts[0]);
        if (isset($this->aliases[$first])) {
            $this->used[$first] = true;

            return $this->aliases[$first].(isset($parts[1]) ? '\\'.$parts[1] : '');
        }

        return ('' === $this->namespace->name ? '' : $this->namespace->name.'\\').$name;
    }

    private function isReserved(string $name): bool
    {
        if (str_contains($name, '\\')) {
            return false;
        }

        return Usages::isReservedType($name) || $this->isDeclaredType($name);
    }

    private function isDeclaredType(string $name): bool
    {
        foreach ($this->reserved as $names) {
            if (isset($names[$name])) {
                return true;
            }
        }

        return false;
    }

    /** The fully qualified name, without the leading backslash. */
    private function resolve(string $name): string
    {
        if (str_starts_with($name, '\\')) {
            return substr($name, 1);
        }

        if ($this->isReserved($name)) {
            return $name;
        }

        $parts = explode('\\', $name, 2);
        $first = strtolower($parts[0]);
        if (isset($this->nameByShortName[$first])) {
            $this->used[$first] = true;

            return $this->nameByShortName[$first].(isset($parts[1]) ? '\\'.$parts[1] : '');
        }

        return ('' === $this->namespace->name ? '' : $this->namespace->name.'\\').$name;
    }

    private function shortest(string $fullName): string
    {
        if ($this->isReserved($fullName)) {
            return $fullName;
        }

        $namespace = $this->namespace->name;
        $result = null;
        $minimum = 0;
        if (str_starts_with($fullName, $namespace.'\\')) {
            $relative = substr($fullName, strlen($namespace) + 1);
            if (!isset($this->nameByShortName[strtolower(explode('\\', $relative, 2)[0])]) && !$this->isReserved($relative)) {
                $result = $relative;
                $minimum = substr_count($namespace, '\\') + 1;
            }
        }

        $prefix = $fullName;
        for ($i = substr_count($fullName, '\\'); $i >= $minimum; --$i) {
            if (isset($this->uses[$prefix])) {
                $candidate = $this->uses[$prefix].substr($fullName, strlen($prefix));
                if (!$this->isReserved($candidate)) {
                    $this->used[strtolower($this->uses[$prefix])] = true;
                    $result = $candidate;

                    break;
                }
            }

            if ($i > 0) {
                $prefix = substr($prefix, 0, (int) strrpos($prefix, '\\'));
            }
        }

        if (null === $result) {
            $candidate = $this->shortNameByNormalizedName[$this->normalize($fullName)] ?? null;
            if (null !== $candidate && !$this->isReserved($candidate)) {
                $this->used[strtolower($candidate)] = true;
                $result = $candidate;
            }
        }

        if (null !== $result) {
            return $result;
        }

        // Nothing shorter: the backslash is needed unless the name means the same without it.
        return '' !== $namespace || isset($this->nameByShortName[strtolower(explode('\\', $fullName, 2)[0])])
            ? '\\'.$fullName
            : $fullName;
    }

    private function normalize(string $name): string
    {
        $slash = strrpos($name, '\\');

        return false === $slash ? strtolower($name) : substr($name, 0, $slash + 1).strtolower(substr($name, $slash + 1));
    }
}
