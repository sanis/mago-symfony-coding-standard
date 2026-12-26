<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class ElseifRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'elseif';
    }

    public function testJoinsElseAndIf(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                if ($a) {
                } elseif ($b) {
                }

                PHP,
            <<<'PHP'
                <?php

                if ($a) {
                } else if ($b) {
                }

                PHP,
        );
    }

    public function testKeepsAnElseIfWhoseCommentWouldBeLost(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                if ($a) {
                } else/* b */ if ($b) {
                } else// phpcs:ignore
                if ($c) {
                } elseif ($d) {
                }

                PHP,
            <<<'PHP'
                <?php

                if ($a) {
                } else/* b */ if ($b) {
                } else// phpcs:ignore
                if ($c) {
                } else if ($d) {
                }

                PHP,
        );
    }
}
