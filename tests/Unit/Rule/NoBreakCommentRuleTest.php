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
}
