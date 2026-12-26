<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class YodaStyleRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'yoda_style';
    }

    public function testPutsTheConstantSideFirst(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                $x = null === $a || 1 !== foo();

                PHP,
            <<<'PHP'
                <?php

                $x = $a === null || foo() !== 1;

                PHP,
        );
    }

    public function testLeavesComparisonsOfTwoVariableSides(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                $x = $a[0] === f($a);
                $y = $b == self::make($b);

                PHP,
        );
    }
}
