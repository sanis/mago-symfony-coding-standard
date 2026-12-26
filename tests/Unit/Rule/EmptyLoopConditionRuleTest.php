<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class EmptyLoopConditionRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'empty_loop_condition';
    }

    public function testWritesWhileTrue(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                  while (true){
                    f();
                }

                PHP,
            <<<'PHP'
                <?php

                for (;;) {
                    f();
                }

                PHP,
        );
    }

    public function testKeepsTheAlternativeSyntaxOfAFor(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                for (;;):
                    f();
                endfor;

                PHP,
        );
    }

    public function testKeepsALineCommentFromTakingInCode(): void
    {
        $program = <<<'PHP'
            <?php

            do { break; } while (true // x
            ); echo 'a';
            for (;; // x
            ) break;
            echo 'b';
            for (;; # x
            ) {
                break;
            }
            echo 'c';
            for(;;){break;}

            PHP;

        $this->assertKeepsBehaviour('abc', $program);
        $this->assertFixes(str_replace('for(;;){break;}', 'while (true){break;}', $program), $program);
    }
}
