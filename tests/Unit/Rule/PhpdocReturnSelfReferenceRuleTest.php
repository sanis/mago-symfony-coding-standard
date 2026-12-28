<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class PhpdocReturnSelfReferenceRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'phpdoc_return_self_reference';
    }

    public function testFindsAMethodAfterBracesInsideStrings(): void
    {
        $code = <<<'PHP'
            <?php
            class Foo
            {
                public function a($x) { return "{$x} ${x}"; }

                /** @return %s */
                public function b() {}
            }

            PHP;

        $this->assertFixes(sprintf($code, '$this|null'), sprintf($code, '@this | null'));
    }

    public function testSplitsAUnionHoldingACovariantNullableType(): void
    {
        $code = "<?php\nclass Foo\n{\n    /** @return Collection<covariant ?Bar>|%s */\n    public function a() {}\n}\n";

        $this->assertFixes(sprintf($code, '$this'), sprintf($code, '@this'));
    }

    public function testLeavesAFunctionThatIsNoMethod(): void
    {
        $this->assertAccepts("<?php\nclass Foo\n{\n    public function a()\n    {\n        /** @return @this */\n        function b() {}\n    }\n}\n");
    }

    public function testLeavesAClosureInAConstantDefault(): void
    {
        $code = "<?php\nclass Foo\n{\n    public const B = [/** @return this */ static function () {}];\n\n    /** @return %s */\n    public function a() {}\n}\n";

        $this->assertFixes(sprintf($code, '$this'), sprintf($code, 'this'));
    }
}
