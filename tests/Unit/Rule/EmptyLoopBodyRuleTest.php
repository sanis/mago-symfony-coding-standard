<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class EmptyLoopBodyRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'empty_loop_body';
    }

    public function testWritesBraces(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                while (f()){}

                PHP,
            <<<'PHP'
                <?php

                while (f());

                PHP,
        );
    }

    public function testKeepsTheEndOfADo(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                do f(); while (g());

                PHP,
        );
    }
}
