<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class PhpdocOrderRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'phpdoc_order';
    }

    public function testOrdersParamReturnThrows(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                /**
                 * Does it.
                 *
                 * @param int $a the first,
                 *               over two lines
                 * @return int
                 * @throws \RuntimeException
                 */
                function f($a) {}

                PHP,
            <<<'PHP'
                <?php

                /**
                 * Does it.
                 *
                 * @throws \RuntimeException
                 * @return int
                 * @param int $a the first,
                 *               over two lines
                 */
                function f($a) {}

                PHP,
        );
    }

    public function testLeavesOtherTagsAlone(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                /**
                 * @see Foo
                 * @param int $a
                 * @return int
                 */
                function f($a) {}

                PHP,
        );
    }
}
