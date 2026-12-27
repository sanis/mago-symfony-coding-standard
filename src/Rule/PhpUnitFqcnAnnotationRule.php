<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\PhpUnit\TestClasses;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `php_unit_fqcn_annotation`: `@covers Foo\Bar` becomes
 * `@covers \Foo\Bar`, as do `@expectedException`, `@coversDefaultClass` and
 * `@uses`, in the docblock of a test class and those inside it.
 *
 * Ported from `PhpUnitFqcnAnnotationFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpUnitFqcnAnnotationRule extends AbstractDocBlockRule
{
    protected function fixerName(): string
    {
        return 'php_unit_fqcn_annotation';
    }

    protected function name(): string
    {
        return 'PHPUnit fully qualified annotations';
    }

    protected function message(): string
    {
        return 'Start the class name of a PHPUnit annotation with `\\`.';
    }

    /** @return array<int, true> the docblocks of the test classes */
    protected function prepare(Tokens $tokens): array
    {
        $docBlocks = [];
        foreach (TestClasses::of($tokens) as $class) {
            $own = TestClasses::docBlock($tokens, $class->keyword);
            if (null !== $own) {
                $docBlocks[$own] = true;
            }
        }

        foreach (TestClasses::bodyTokens($tokens) as $index) {
            if ($tokens->is($index, T_DOC_COMMENT)) {
                $docBlocks[$index] = true;
            }
        }

        return $docBlocks;
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        if (!isset($state[$index])) {
            return $docBlock;
        }

        return Preg::replace(
            '~^(\s*\*\s*@(?:expectedException|covers|coversDefaultClass|uses)\h+)(?!(?:self|static)::)(\w.*)$~m',
            '$1\\\$2',
            $docBlock,
        );
    }
}
