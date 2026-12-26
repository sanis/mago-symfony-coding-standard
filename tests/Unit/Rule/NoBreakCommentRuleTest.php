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
}
