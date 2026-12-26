<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class NoUnneededBracesRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'no_unneeded_braces';
    }

    public function testRemovesBracesOfNoStatement(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php


                    f();


                PHP,
            <<<'PHP'
                <?php

                {
                    f();
                }

                PHP,
        );
    }

    public function testKeepsAFunctionImportInBraces(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                use A\{function b};

                PHP,
        );
    }
}
