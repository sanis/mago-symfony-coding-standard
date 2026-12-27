<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class NoUselessReturnRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'no_useless_return';
    }

    public function testRemovesTheLastReturn(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                function f()
                {
                    g();
                    
                }

                PHP,
            <<<'PHP'
                <?php

                function f()
                {
                    g();
                    return;
                }

                PHP,
        );
    }
}
