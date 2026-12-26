<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class ControlStructureBracesRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'control_structure_braces';
    }

    public function testEnclosesNestedBodies(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                if ($a) {
                    foreach ($b as $c) {
                        f($c); } }

                PHP,
            <<<'PHP'
                <?php

                if ($a)
                    foreach ($b as $c)
                        f($c);

                PHP,
        );
    }

    public function testLeavesAnEmptyBody(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                for (;;);

                while ($x) if ($b) l: g();

                if ($a) { x(); } else m: g();

                PHP,
        );
    }

    public function testLeavesTheLoopAfterADoOutOfTheBody(): void
    {
        $this->assertKeepsBehaviour('abce', <<<'PHP'
            <?php

            function f($a)
            {
                $i = 0;
                if ($a) do echo 'd'; while (false);
                while ($i++ < 1) echo 'a';
                foreach ([] as $x) do echo 'd'; while (false);
                while ($i++ < 3) echo 'b';
                for (; $a;) do echo 'd'; while (false);
                while ($i++ < 5) echo 'c';
                if (!$a) {} else do echo 'd'; while (false);
                while ($i++ < 7) echo 'e';
            }

            f(0);

            PHP);
    }

    public function testEnclosesAWholeAlternativeIf(): void
    {
        $program = <<<'PHP'
            <?php

            function f($a, $b, $c)
            {
                if ($a) if ($b): echo 'x'; elseif ($c): echo 'z'; endif; else echo 'y';
                echo ',';
            }

            f(true, false, true);
            f(false, false, false);

            PHP;

        $this->assertKeepsBehaviour('z,y,', $program);
        $this->assertFixes(
            str_replace(
                "if (\$a) if (\$b): echo 'x'; elseif (\$c): echo 'z'; endif; else echo 'y';",
                "if (\$a) { if (\$b): echo 'x'; elseif (\$c): echo 'z'; endif; } else { echo 'y'; }",
                $program,
            ),
            $program,
        );
    }
}
