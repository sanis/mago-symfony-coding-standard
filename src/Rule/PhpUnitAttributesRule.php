<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\OptInRuleInterface;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\EmptyDocBlock;
use Sanis\MagoSymfony\PhpUnit\TestAnnotation;
use Sanis\MagoSymfony\PhpUnit\TestAttributes;
use Sanis\MagoSymfony\PhpUnit\TestClasses;
use Sanis\MagoSymfony\PhpUnit\TestMethods;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Declarations;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/** Ported from PhpUnitAttributesFixer (MIT, see THIRD_PARTY_NOTICES.md). */
final class PhpUnitAttributesRule extends AbstractTokenRule implements OptInRuleInterface
{
    protected function fixerName(): string
    {
        return 'php_unit_attributes';
    }

    protected function name(): string
    {
        return 'PHPUnit attributes';
    }

    protected function message(): string
    {
        return 'Replace PHPUnit annotations with attributes.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $declarations = CurrentFile::declarations($tokens);
        foreach (TestClasses::of($tokens) as $class) {
            if (null !== $class->name) {
                yield from $this->convert($tokens, $file, $declarations, $class->keyword, $class->keyword);
            }

            foreach (array_reverse(TestMethods::of($class)) as $method) {
                yield from $this->convert($tokens, $file, $declarations, $method->first, $method->keyword);
            }
        }
    }

    /** @return iterable<int, Rewrite> */
    private function convert(Tokens $tokens, SourceFile $file, Declarations $declarations, int $first, int $keyword): iterable
    {
        $index = TestClasses::docBlock($tokens, $first);
        // An attribute inserted after a class modifier would not parse.
        if (null === $index || $tokens->is($tokens->previous($index), T_FINAL, T_ABSTRACT, T_READONLY, ']')) {
            return;
        }

        $block = new DocBlock($tokens->all[$index]->text);
        $class = $tokens->is($keyword, T_CLASS);
        $converter = new TestAnnotation($declarations, $index);
        $present = array_fill_keys(iterator_to_array(TestAttributes::between($tokens, $file, $index + 1, $keyword)), true);
        $space = $tokens->is($index + 1, T_WHITESPACE) ? $tokens->all[$index + 1]->text : ' ';
        $attributes = '';
        $added = [];
        foreach ($block->getAnnotations() as $annotation) {
            $converted = $converter->convert($annotation, $class);
            // PHPUnit ignores annotation metadata once attributes take over.
            // Keep the whole block if only part of its metadata would survive.
            if (null === $converted) {
                return;
            }

            if ([] === $converted) {
                continue;
            }

            foreach ($converted as $attribute) {
                $name = explode('(', $attribute, 2)[0];
                if (
                    'TestWithJson' === $name
                    && isset($present['TestWith'])
                    || isset($present[$name])
                    && in_array($name, ['RequiresPhp', 'CoversNothing'], true)
                ) {
                    continue;
                }

                if ([] !== $present || isset($added[$name]) && !self::repeatable($name)) {
                    return;
                }

                $added[$name] = true;
                $attributes .= $space.'#[\\'.TestAttributes::PREFIX.$attribute.']';
            }

            $annotation->remove();
        }

        $names = array_keys($added);
        if (
            isset($added['TestWithJson'])
            && (
                isset($added['DataProvider'])
                || isset($added['DataProviderExternal'])
            )
            || count(array_intersect($names, ['Small', 'Medium', 'Large'])) > 1
            || isset($added['CoversNothing'])
            && [] !== array_intersect($names, ['CoversClass', 'CoversTrait', 'CoversMethod', 'CoversFunction'])
        ) {
            return;
        }

        $content = $block->getContent();
        $replacement =
            '' !== $attributes && EmptyDocBlock::enabled($file) && ('' === $content || EmptyDocBlock::matches($content))
                ? substr($attributes, strlen($space))
                : $content.$attributes;
        if ($replacement !== $tokens->all[$index]->text) {
            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, $replacement);

            yield $index => $rewrite;
        }
    }

    private static function repeatable(string $name): bool
    {
        return (
            str_starts_with($name, 'Depends')
                || str_starts_with($name, 'Uses')
                || str_starts_with($name, 'Covers')
                && 'CoversNothing' !== $name
                || in_array($name, ['Group', 'Ticket', 'TestWithJson', 'DataProvider', 'DataProviderExternal', 'RequiresPhpExtension', 'RequiresSetting', 'RequiresFunction', 'RequiresMethod'], true)
        );
    }
}
