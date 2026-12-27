<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;

final class NoBreakCommentRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'no_break_comment';
    }

    public function testAddsTheComment(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                switch ($a) {
                    case 1:
                        f();
                        // no break
                    case 2:
                        g();
                }

                PHP,
            <<<'PHP'
                <?php

                switch ($a) {
                    case 1:
                        f();
                    case 2:
                        g();
                }

                PHP,
        );
    }

    public function testLeavesTheCasesOfAnEnumAlone(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                enum E
                {
                    /** a */
                    case A;
                    /** b */
                    case B;
                    #[X] case C;

                    public function f($a)
                    {
                        switch ($a) {
                            case 1:
                                break;
                        }
                    }
                }

                PHP,
        );
    }

    public function testDoesNotSkipTheStatementAfterAnEmptyBody(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                switch ($a) {
                    case 1:
                        while (f());
                        break;
                    case 2:
                        if ($b) g(); else;
                        break;
                    case 3:
                        g();
                }

                PHP,
        );
    }

    public function testSeesWhereAStructureWithoutBracesEnds(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                switch ($a) {
                    case 1:
                        if ($b) echo 1 ?>
                <?php
                        break;
                    case 2:
                        while (f()) ?>
                <?php
                        break;
                    case 3:
                        if ($b): ?>x<?php endif ?>
                <?php
                        break;
                    case 4:
                        foreach ($c as $d): ?>x<?php endforeach ?>
                <?php
                        break;
                    case 5:
                        if ($b) {} else if ($c) {}
                        break;
                    case 6:
                        if ($b) foreach ($c as $d) {}
                        break;
                    case 7:
                        echo Foo::class ?>
                <?php
                        break;
                    case 8:
                        if ($b) l: f();
                    case 9:
                        g();
                }

                PHP,
        );
    }

    public function testFindsAFallThroughAfterAStructure(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                switch ($a) {
                    case 1:
                        if ($b) foreach ($c as $d) { g(); }
                        // no break
                    case 2:
                        if ($b) { f(); } else if ($c) { g(); }
                        // no break
                    case 3:
                        $x = new class extends B { public $y; };
                        // no break
                    case 4:
                        if ($b) l: f();
                    case 5:
                        g();
                        // no break
                    case 6:
                        h();
                }

                PHP,
            <<<'PHP'
                <?php

                switch ($a) {
                    case 1:
                        if ($b) foreach ($c as $d) { g(); }
                    case 2:
                        if ($b) { f(); } else if ($c) { g(); }
                    case 3:
                        $x = new class extends B { public $y; };
                    case 4:
                        if ($b) l: f();
                    case 5:
                        g();
                    case 6:
                        h();
                }

                PHP,
        );
    }

    public function testLeavesACaseWithAConditionalExitAlone(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                switch ($a) {
                    case 1:
                        $b or exit;
                        // no break
                    case 2:
                        $b || die();
                    case 3:
                        $b ?: exit;
                        // no break
                    case 4:
                        g();
                        // no break
                    case 5:
                        exit;
                    case 6:
                        h();
                }

                PHP,
            <<<'PHP'
                <?php

                switch ($a) {
                    case 1:
                        $b or exit;
                        // no break
                    case 2:
                        $b || die();
                    case 3:
                        $b ?: exit;
                        // no break
                    case 4:
                        g();
                    case 5:
                        exit;
                    case 6:
                        h();
                }

                PHP,
        );
    }

    public function testDoesNotCutACaseExpressionShort(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                switch ($a) {
                    case $b ? 1 : 2:
                    case $b ?: 2:
                    case fn (): int => 1:
                    case ($b ? 1 : 2):
                    case f(x: 1):
                    case (function () { return 1; })():
                        break;
                    case $b ? 3 : 4:
                        g();
                    case ($b ? 5 : 6):
                        g();
                        // no break
                    case 7:
                        h();
                }

                PHP,
            <<<'PHP'
                <?php

                switch ($a) {
                    case $b ? 1 : 2:
                    case $b ?: 2:
                    case fn (): int => 1:
                    case ($b ? 1 : 2):
                    case f(x: 1):
                    case (function () { return 1; })():
                        break;
                    case $b ? 3 : 4:
                        g();
                    case ($b ? 5 : 6):
                        g();
                    case 7:
                        h();
                }

                PHP,
        );
    }

    public function testLeavesACaseThatDeclaresAnEnumAlone(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                switch ($a) {
                    case 1:
                        enum E
                        {
                            case A;
                        }
                        break;
                    case 2:
                        g();
                        // no break
                    case 3:
                        h();
                }

                PHP,
            <<<'PHP'
                <?php

                switch ($a) {
                    case 1:
                        enum E
                        {
                            case A;
                        }
                        break;
                    case 2:
                        g();
                    case 3:
                        h();
                }

                PHP,
        );
    }

    public function testLeavesACaseThatDeclaresAMethodWithoutABodyAlone(): void
    {
        $this->assertAccepts(<<<'PHP'
            <?php

            switch ($a) {
                case 1:
                    interface I
                    {
                        public function foo();
                    }
                    break;
                case 2:
                    g();
            }

            PHP);
        $this->assertAccepts(<<<'PHP'
            <?php

            switch ($a) {
                case 1:
                    trait T
                    {
                        abstract public function foo();
                    }
                    break;
                case 2:
                    g();
            }

            PHP);
    }

    public function testFindsTheBodyOfAMatch(): void
    {
        $this->assertAccepts(<<<'PHP'
            <?php

            switch ($a) {
                case 1:
                    $x = match (new \DateTimeImmutable > $b) { true => f(), false => g() };
                    break;
                case 2:
                    return h(function () { f(); });
                case 3:
                    g();
            }

            PHP);
        $this->assertAccepts(<<<'PHP'
            <?php

            switch ($a) {
                case 1:
                    $x = match (true) { get($b) => 1, default => 2 };
                    break;
                case 2:
                    return h(function () { f(); });
                case 3:
                    g();
            }

            PHP);
    }

    #[DataProvider('labelsWithAShortTernary')]
    public function testFindsTheEndOfACaseWithAShortTernary(string $label): void
    {
        $this->assertFixes(
            "<?php\nswitch (\$x) {\n    case $label: return 1; \n    default:\n        return 2;\n}\n",
            "<?php\nswitch (\$x) {\n    case $label: return 1; // no break\n    default:\n        return 2;\n}\n",
        );
    }

    /** @return iterable<string, array{string}> */
    public static function labelsWithAShortTernary(): iterable
    {
        yield 'alone' => ['$a ?: $b'];
        yield 'twice' => ['$a ?: f() ?: A::B'];
    }
}
