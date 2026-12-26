<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\RequiresPhp;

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

    #[RequiresPhp('>= 8.3')]
    public function testKeepsTheEndOfAStatementWithAnAnonymousClass(): void
    {
        $program = <<<'PHP'
            <?php

            readonly class R {}

            class B
            {
                public function __invoke()
                {
                    echo 'called';
                }
            }

            #[Attribute]
            class A {}

            $h = new readonly class extends R {};
            echo 'a';;
            $x = new #[A] class extends B {}; (function () { echo 'b'; })();

            PHP;

        $this->assertKeepsBehaviour('ab', $program);
        $this->assertFixes(str_replace("echo 'a';;", "echo 'a';", $program), $program);
    }
}
