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

    public function testKeepsAnElseWhereABranchMayGoOn(): void
    {
        $program = <<<'PHP'
            <?php

            function f($a, $b)
            {
                if ($a) { echo 'x'; } elseif (array_filter($b, function ($c) { if ($c) { return true; } return false; })) { return 1; } else { echo 'y'; }
                echo 'z';
            }

            function g($a, $b)
            {
                if ($a) foreach ($b as $c) { echo $c; return $c; } else { echo 'g'; }
                echo '.';
            }

            function h($a)
            {
                if ($a) while (false) { echo 'f'; break; } else echo 'h';
                echo '.';
            }

            function i($a, $b)
            {
                if ($a) switch ($b) { case 1: echo 'f'; return; } else echo 'i';
                echo '.';
            }

            f(true, []);
            f(false, []);
            g(true, []);
            g(false, []);
            h(true);
            h(false);
            i(true, 2);
            i(false, 1);

            PHP;

        $this->assertKeepsBehaviour('xzyz.g..h..i.', $program);
        $this->assertAccepts($program);
    }

    public function testSeesWhereAnEmptyElseEnds(): void
    {
        $program = <<<'PHP'
            <?php

            function f($a, $b)
            {
                if ($a) { echo 'x'; } else; if ($b) echo 'y'; else echo 'z';
            }

            function g($a, $b)
            {
                if ($a) if ($b) echo 'i'; else; else echo 'o';
            }

            function h($a)
            {
                if ($a) { return; } else { echo 'h'; }
            }

            function j($a)
            {
                do if ($a) ; else ; while (false);
                do while (false) if ($a) ; else ; while (false);
                echo 'j';
            }

            f(true, true);
            f(false, false);
            j(true);
            g(true, false);
            g(false, false);
            h(false);

            PHP;

        $this->assertKeepsBehaviour('xyzjoh', $program);
        $this->assertFixes(
            str_replace(
                ['} else; if', "if (\$a) { return; } else { echo 'h'; }"],
                ['} ; if', "if (\$a) { return; }   echo 'h'; "],
                $program,
            ),
            $program,
        );
    }
}
