<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\PhpDoc\AbstractEditRule;
use Sanis\MagoSymfony\PhpDoc\Annotation;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\PhpDoc\TypeExpression;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Declarations;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_superfluous_phpdoc_tags` with Symfony's options
 * (`allow_hidden_params` and `remove_inheritdoc` on).
 *
 * Removes `@param`, `@return` and `@var` tags that say no more than the native
 * type, `@inheritDoc`, and `@abstract` or `@final` on a declaration that
 * already has the modifier. With `allow_mixed`, off as in Symfony, a `mixed` tag
 * stays where there is no native type.
 *
 * Ported from `NoSuperfluousPhpdocTagsFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoSuperfluousPhpdocTagsRule extends AbstractEditRule
{
    private const NO_TYPE = ['types' => [], 'allowsNull' => true];

    private const RESERVED_TYPES = [
        'array',
        'bool',
        'callable',
        'false',
        'float',
        'int',
        'iterable',
        'list',
        'mixed',
        'never',
        'null',
        'object',
        'parent',
        'resource',
        'self',
        'static',
        'string',
        'true',
        'void',
    ];

    private const MODIFIERS = ['private', 'protected', 'public', 'abstract', 'final', 'static', 'readonly'];

    private const NAME_TOKENS = [
        T_STRING,
        T_NS_SEPARATOR,
        T_NAME_QUALIFIED,
        T_NAME_FULLY_QUALIFIED,
        T_NAME_RELATIVE,
    ];

    public function __construct(
        private readonly bool $allowMixed = false,
    ) {
    }

    protected function fixerName(): string
    {
        return 'no_superfluous_phpdoc_tags';
    }

    protected function name(): string
    {
        return 'No superfluous PHPDoc tags';
    }

    protected function message(): string
    {
        return 'Remove PHPDoc tags that add nothing to the native declaration.';
    }

    protected function edits(Tokens $tokens): iterable
    {
        $declarations = CurrentFile::declarations($tokens);
        $promoted = [];
        foreach (CurrentFile::classElements($tokens)->all as $class) {
            foreach ($class->members as $member) {
                if (ClassMember::PROMOTED_PROPERTY === $member->kind) {
                    $promoted[$member->keyword] = true;
                }
            }
        }

        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_DOC_COMMENT)) {
                continue;
            }

            $element = $this->documentedElement($tokens, $index);
            if (null === $element) {
                continue;
            }

            [$type, $start, $modifiers, $typeStart] = $element;
            $doc = new DocBlock($this->removeInheritDoc($token->text));
            if ('property' === $type) {
                $native = null === $typeStart ? self::NO_TYPE : $this->typeHint($tokens, $typeStart);
                foreach ($doc->getAnnotationsOfType(['var']) as $annotation) {
                    if ($this->isSuperfluous($annotation, $native, $index, $declarations)) {
                        $annotation->remove();
                    }
                }
            } else {
                if ('function' === $type) {
                    $this->fixFunction($doc, $tokens, $start, $index, $declarations);
                }

                $this->removeModifierTags($doc, $modifiers);
            }

            $content = $doc->getContent();
            if (isset($promoted[$start]) && $content !== $token->text && ('' === $content || Preg::match('#^/\*\*[\s*]*\*/$#', $content))) {
                yield $index => $this->removePromotedDocBlock($tokens, $index);

                continue;
            }

            yield $index => [$token->pos, $token->pos + strlen($token->text), '' === $content ? '/**  */' : $content];
        }
    }

    /** @return array{int, int, string} */
    private function removePromotedDocBlock(Tokens $tokens, int $index): array
    {
        [$start, $end, $replacement] = $this->removal($tokens, $index);
        $before = $tokens->all[$index - 1];
        $after = $tokens->all[$index + 1];
        if ($after->is(T_DOC_COMMENT) && Preg::match('/\w\z/', $before->text)) {
            $replacement = ' ';
        } elseif ($after->is(T_WHITESPACE)) {
            if ($before->is(T_WHITESPACE) && Preg::match('/\R(\h*)\z/', $before->text, $indent) && Preg::match('/^\h*\R/', $after->text, $line)) {
                $start -= strlen($indent[1]);
                $end += strlen($line[0]);
            } elseif ($before->is([T_WHITESPACE, '(']) && Preg::match('/^\h+/', $after->text, $space)) {
                $end += strlen($space[0]);
            }
        }

        return $this->withNeighbours($tokens, $index, $start, $end, $replacement);
    }

    /**
     * What the docblock is attached to.
     *
     * @return array{'classy'|'function'|'property', int, list<string>, int|null}|null
     *                                                                                 the kind, its keyword or variable, its modifiers and the start of its type
     */
    private function documentedElement(Tokens $tokens, int $docBlock): ?array
    {
        $index = $tokens->next($docBlock);
        while (null !== $index && $tokens->is($index, T_ATTRIBUTE)) {
            $end = $tokens->blockEnd($index);
            $index = null === $end ? null : $tokens->next($end);
        }

        $modifiers = [];
        $typeStart = null;
        for (; null !== $index; $index = $tokens->next($index)) {
            $token = $tokens->all[$index];
            $text = strtolower($token->text);

            if ($token->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM])) {
                return ['classy', $index, $modifiers, $typeStart];
            }

            if ($token->is([T_FUNCTION, T_FN])) {
                return ['function', $index, $modifiers, $typeStart];
            }

            if ($token->is(T_VARIABLE)) {
                return ['property', $index, $modifiers, $typeStart];
            }

            if (in_array($text, self::MODIFIERS, true)) {
                $modifiers[] = $text;
            } elseif (1 === preg_match('/^(public|protected|private)\(set\)$/', $text)) {
                $modifiers[] = $text;
            } elseif (
                $token->is([...self::NAME_TOKENS, T_ARRAY])
                || '?' === $text
                || '|' === $text
                || (
                    '&' === $text
                    && !$this->isReference($tokens, $index)
                )
            ) {
                $typeStart ??= $index;
            } else {
                break;
            }
        }

        return null;
    }

    private function fixFunction(DocBlock $doc, Tokens $tokens, int $function, int $docBlock, Declarations $declarations): void
    {
        $open = $tokens->nextOf($function, '(');
        $close = null === $open ? null : $tokens->blockEnd($open);
        if (null === $open || null === $close) {
            return;
        }

        $parameters = $this->parameters($tokens, $open, $close);
        foreach ($doc->getAnnotationsOfType(['param']) as $annotation) {
            $name = $annotation->getVariableName();
            $native = null === $name ? self::NO_TYPE : $parameters[$name] ?? null;

            // A `@param` naming no parameter is superfluous in itself.
            if (null === $native || $this->isSuperfluous($annotation, $native, $docBlock, $declarations)) {
                $annotation->remove();
            }
        }

        $return = $this->returnType($tokens, $close);
        foreach ($doc->getAnnotationsOfType(['return']) as $annotation) {
            if ($this->isSuperfluous($annotation, $return, $docBlock, $declarations)) {
                $annotation->remove();
            }
        }
    }

    /** @return array<string, array{types: list<string>, allowsNull: bool}> */
    private function parameters(Tokens $tokens, int $open, int $close): array
    {
        $parameters = [];
        $before = $open;
        $enclosing = [];
        $code = '';

        for ($index = $open + 1; $index < $close; ++$index) {
            $token = $tokens->all[$index];
            $code .= $token->text;

            if (ord('(') === $token->id) {
                $enclosing[] = $before;
                $before = $index;
            } elseif (ord(')') === $token->id) {
                $before = array_pop($enclosing) ?? $open;
            } elseif (ord(',') === $token->id) {
                $before = $index;
            } elseif ($token->is(T_ATTRIBUTE)) {
                $end = $tokens->blockEnd($index);
                if (null !== $end) {
                    $code .= implode('', array_map(
                        static fn (\PhpToken $inner): string => $inner->text,
                        array_slice($tokens->all, $index + 1, $end - $index),
                    ));
                    $before = $index = $end;
                }
            } elseif ($token->is(T_VARIABLE)) {
                $typeStart = $tokens->next($before);
                $native =
                    null === $typeStart || $typeStart === $index
                        ? self::NO_TYPE
                        : $this->typeHint($tokens, $typeStart);

                if (!$native['allowsNull']) {
                    $equals = $tokens->next($index);
                    $default = null === $equals || '=' !== $tokens->all[$equals]->text ? null : $tokens->next($equals);
                    if (null !== $default && 'null' === strtolower($tokens->all[$default]->text)) {
                        $native['allowsNull'] = true;
                    }
                }

                $parameters[$token->text] = $native;
            }
        }

        // Parameters kept only in a comment, such as `/* , $options = [] */`, count as declared.
        // Unlike PHP-CS-Fixer, a comment right after the `)` counts too: `mago format`
        // moves such a comment there.
        for ($index = $close + 1, $count = count($tokens->all); $index < $count; ++$index) {
            $token = $tokens->all[$index];
            if (in_array($token->text, ['{', ';'], true) || $token->is(T_DOUBLE_ARROW)) {
                break;
            }

            if ($token->is([T_COMMENT, T_DOC_COMMENT])) {
                $code .= $token->text;
            }
        }

        foreach (Preg::matchAll('~(/\*.*?\*/)~s', $code) as $comment) {
            foreach (Preg::matchAll('~(\$\w+)~', $comment) as $hidden) {
                $parameters[$hidden] = self::NO_TYPE;
            }
        }

        return $parameters;
    }

    /** @return array{types: list<string>, allowsNull: bool} */
    private function returnType(Tokens $tokens, int $close): array
    {
        $colon = $tokens->next($close);
        if (null === $colon || ':' !== $tokens->all[$colon]->text) {
            return self::NO_TYPE;
        }

        $start = $tokens->next($colon);

        return null === $start ? self::NO_TYPE : $this->typeHint($tokens, $start);
    }

    /** @return array{types: list<string>, allowsNull: bool} */
    private function typeHint(Tokens $tokens, int $index): array
    {
        $allowsNull = false;
        $types = [];

        while (null !== $index) {
            $text = strtolower($tokens->all[$index]->text);
            // Unlike PHP-CS-Fixer, the type is read past `final`, and past `readonly` with a set visibility.
            if (
                in_array($text, ['readonly', 'public', 'protected', 'private', 'final'], true)
                || 1 === preg_match('/^(public|protected|private)\(set\)$/', $text)
            ) {
                $index = $tokens->next($index);

                continue;
            }

            if ('?' === $text) {
                $allowsNull = true;
                $index = $tokens->next($index);
            }

            $type = '';
            while (null !== $index && $tokens->is($index, ...self::NAME_TOKENS, ...[T_STATIC, T_ARRAY, T_CALLABLE])) {
                $type .= $tokens->all[$index]->text;
                $index = $tokens->next($index);
            }

            if ('' === $type || null === $index) {
                break;
            }

            $types[] = $type;
            $glue = $tokens->all[$index]->text;
            if ('|' !== $glue && ('&' !== $glue || $this->isReference($tokens, $index))) {
                break;
            }

            $index = $tokens->next($index);
        }

        return ['types' => $types, 'allowsNull' => $allowsNull];
    }

    /** Whether a `&` passes by reference rather than intersecting two types. */
    private function isReference(Tokens $tokens, int $index): bool
    {
        return $tokens->is($tokens->next($index), T_VARIABLE, T_ELLIPSIS);
    }

    /** @param array{types: list<string>, allowsNull: bool} $native */
    private function isSuperfluous(Annotation $annotation, array $native, int $docBlock, Declarations $declarations): bool
    {
        $types = '(?:\h+'.TypeExpression::REGEX_TYPES.')?(?!\S)';
        $pattern = match ($annotation->getTagName()) {
            'param' => '{\*\h*@param'.$types.'(?:\h+(?:\&\h*)?(?:\.{3}\h*)?\$\S+)?(?:\s+(?<description>(?!\*+\/)\S+))?}s',
            'var' => '{\*\h*@var'.$types.'(?:\h+\$(?!this\b\S*\*\/)\S+)?(?:\s+(?<description>(?!\*\/)\S+))?}s',
            default => '{\*\h*@return'.$types.'(?:\s+(?<description>(?!\*\/)\S+))?}s',
        };

        // Malformed tags and tags with a description are kept.
        if (!Preg::match($pattern, $annotation->getContent(), $matches) || isset($matches['description'])) {
            return false;
        }

        if (!isset($matches['types']) || '' === $matches['types']) {
            return true;
        }

        $documented = $this->comparable($annotation->getTypes(), $docBlock, $declarations);
        if (['null'] === $documented && ['null'] !== $native['types']) {
            return false;
        }

        if (['mixed'] === $documented && [] === $native['types']) {
            return !$this->allowMixed;
        }

        $actual = $native['types'];
        if ($native['allowsNull']) {
            $actual[] = 'null';
        }

        $actual = $this->comparable($actual, $docBlock, $declarations);
        if ($documented === $actual) {
            return true;
        }

        // A native type that allows null is matched by a tag that leaves `null` out.
        $documented[] = 'null';
        sort($documented);

        return $actual === $documented;
    }

    /**
     * Resolves types to lowercased, sorted names that can be compared.
     *
     * @param list<string> $types
     *
     * @return list<string>
     */
    private function comparable(array $types, int $docBlock, Declarations $declarations): array
    {
        if (isset($types[0][0]) && '?' === $types[0][0]) {
            $types = [substr($types[0], 1), 'null'];
        }

        $names = array_map(function (string $type) use ($docBlock, $declarations): string {
            if (str_contains($type, '&')) {
                return implode('&', $this->comparable(explode('&', $type), $docBlock, $declarations));
            }

            if ('self' === $type) {
                $type = $declarations->classAt($docBlock) ?? $type;
            }

            $type = strtolower($type);
            $imports = $declarations->imports();
            if (isset($imports[$type])) {
                return $imports[$type];
            }

            if (str_starts_with($type, '\\')) {
                return substr($type, 1);
            }

            $namespace = $declarations->namespaceAt($docBlock);
            if (null !== $namespace && !in_array($type, self::RESERVED_TYPES, true)) {
                return strtolower($namespace).'\\'.$type;
            }

            return $type;
        }, $types);

        sort($names);

        return $names;
    }

    private function removeInheritDoc(string $docBlock): string
    {
        return Preg::replace('~
            # $1: before the @inheritDoc tag
            (
                (?:
                    ^/\*\*
                    (?:\R[ \t]*(?:\*[ \t]*)?)*?
                    |
                    @\N+
                )
                (?:\R[ \t]*(?:\*[ \t]*?)?)*
            )
            [ \t]*
            (?:@inheritDocs?|\{@inheritDocs?\})
            # $2: after the @inheritDoc tag
            (
                (?:\R[ \t]*(?:\*[ \t]*)?)*
                (?:
                    @\N+
                    |
                    (?:\R[ \t]*(?:\*[ \t]*)?)*
                    [ \t]*\*/$
                )
            )
        ~ix', '$1$2', $docBlock);
    }

    /** @param list<string> $modifiers */
    private function removeModifierTags(DocBlock $doc, array $modifiers): void
    {
        foreach (array_intersect(['abstract', 'final'], $modifiers) as $modifier) {
            foreach ($doc->getAnnotationsOfType([$modifier]) as $annotation) {
                $annotation->remove();
            }
        }
    }
}
