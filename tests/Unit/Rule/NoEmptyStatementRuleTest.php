<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class NoEmptyStatementRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'no_empty_statement';
    }

    public function testRemovesASemicolon(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                f();

                PHP,
            <<<'PHP'
                <?php

                f();;

                PHP,
        );
    }

    /** Half-typed code once made the rule loop forever. */
    public function testLeavesAFileThatDoesNotParse(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                f();;
                while (true) {
                    break
                PHP,
        );
    }

    public function testKeepsPropertyHooks(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                interface I
                {
                    public int $a { &get; set; }
                }

                PHP,
        );
    }
}
