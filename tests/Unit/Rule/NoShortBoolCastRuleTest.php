<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class NoShortBoolCastRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'no_short_bool_cast';
    }

    public function testLeavesInstanceofAlone(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                $a = !!$b instanceof C;

                PHP,
        );
    }

    public function testKeepsOneNegationOfThree(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                $a = !(bool)$b;

                PHP,
            <<<'PHP'
                <?php

                $a = !!!$b;

                PHP,
        );
    }
}
