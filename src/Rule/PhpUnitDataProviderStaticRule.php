<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\OptInRuleInterface;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\TypeExpression;
use Sanis\MagoSymfony\PhpUnit\TestAnnotation;
use Sanis\MagoSymfony\PhpUnit\TestAttributes;
use Sanis\MagoSymfony\PhpUnit\TestClasses;
use Sanis\MagoSymfony\PhpUnit\TestMethods;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/** Ported from PhpUnitDataProviderStaticFixer and DataProviderAnalyzer (MIT, see THIRD_PARTY_NOTICES.md). */
final class PhpUnitDataProviderStaticRule extends AbstractTokenRule implements OptInRuleInterface
{
    protected function fixerName(): string
    {
        return 'php_unit_data_provider_static';
    }

    protected function name(): string
    {
        return 'Static PHPUnit data providers';
    }

    protected function message(): string
    {
        return 'Make the data provider static and check for uses of `$this`.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach (TestClasses::of($tokens) as $class) {
            $methods = TestMethods::of($class);
            $providers = [];
            foreach ($methods as $method) {
                foreach ($this->providers($tokens, $file, $method) as $name) {
                    $providers[strtolower($name)] = true;
                }
            }

            foreach (array_reverse($methods) as $method) {
                if (isset($providers[strtolower((string) $method->name)]) && null === $method->modifier('static')) {
                    $rewrite = new Rewrite($tokens);
                    $rewrite->prepend($method->keyword, 'static ');

                    yield $method->keyword => $rewrite;
                }
            }
        }
    }

    /** @return iterable<string> */
    private function providers(Tokens $tokens, SourceFile $file, ClassMember $method): iterable
    {
        $attributes = iterator_to_array(TestAttributes::between($tokens, $file, $method->first, $method->keyword));
        foreach ($attributes as $index => $attribute) {
            $open = $tokens->next($index);
            if ('DataProvider' !== $attribute || !$tokens->is($open, '(')) {
                continue;
            }

            $argument = (int) $tokens->next((int) $open);
            if ($tokens->is($argument, T_CONSTANT_ENCAPSED_STRING) && $tokens->is($tokens->next($argument), ')')) {
                yield substr($tokens->all[$argument]->text, 1, -1);
            }
        }

        $doc = TestClasses::docBlock($tokens, $method->first);
        if (null === $doc || [] !== array_intersect($attributes, TestAttributes::DATA_SOURCES)) {
            return;
        }

        $block = new DocBlock($tokens->all[$doc]->text);
        foreach ($block->getAnnotationsOfType(['dataProvider']) as $annotation) {
            if (preg_match('/^('.TypeExpression::REGEX_IDENTIFIER.')(?:\(\))?$/D', (string) TestAnnotation::value($annotation), $matches)) {
                yield $matches[1];
            }
        }
    }
}
