<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class NoUselessElseRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'no_useless_else';
    }

    public function testRemovesAnElseAfterAReturn(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                function f($a)
                {
                    if ($a) {
                        return 1;
                    }  
                        return 2;
                    
                }

                PHP,
            <<<'PHP'
                <?php

                function f($a)
                {
                    if ($a) {
                        return 1;
                    } else {
                        return 2;
                    }
                }

                PHP,
        );
    }

    public function testKeepsAnElseThatDeclaresOrThatCannotGo(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                if (f()) {
                    return;
                } else {
                    function g() {}
                }

                if (f()) {
                    f() or exit;
                } else {
                    f();
                }

                foreach ($a as $b) if ($b) continue; else f($b);

                PHP,
        );
    }
}
