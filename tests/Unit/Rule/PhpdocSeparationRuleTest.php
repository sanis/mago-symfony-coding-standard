<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class PhpdocSeparationRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'phpdoc_separation';
    }

    public function testSeparatesKindsAndJoinsEqualOnes(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                /**
                 * Does it.
                 *
                 * @param int $a
                 * @param int $b
                 *
                 * @return int
                 *
                 * @deprecated
                 * @see Foo
                 */
                function f($a, $b) {}

                PHP,
            <<<'PHP'
                <?php

                /**
                 * Does it.
                 * @param int $a
                 *
                 * @param int $b
                 * @return int
                 * @deprecated
                 *
                 * @see Foo
                 */
                function f($a, $b) {}

                PHP,
        );
    }
}
