<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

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
}
