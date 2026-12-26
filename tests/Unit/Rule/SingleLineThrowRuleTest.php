<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class SingleLineThrowRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'single_line_throw';
    }

    public function testJoinsTheLines(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                throw new E('a', /* b */1);

                PHP,
            <<<'PHP'
                <?php

                throw new E(
                    'a', // b
                    1
                );

                PHP,
        );
    }

    public function testLeavesACommentThatWouldEndTooEarly(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                throw new E(
                    // a */ b
                    1
                );

                PHP,
        );
    }
}
