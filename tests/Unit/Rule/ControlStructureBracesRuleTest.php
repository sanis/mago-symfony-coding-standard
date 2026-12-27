<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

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

    public function testEnclosesABodyThatStartsWithAParenthesis(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                if ($a) { x(); } else { (g()); }

                if ($a) { x(); } else { ($b)->run(); }

                do { (g()); } while ($a);

                PHP,
            <<<'PHP'
                <?php

                if ($a) { x(); } else (g());

                if ($a) { x(); } else ($b)->run();

                do (g()); while ($a);

                PHP,
        );
    }

    public function testNothingIsLeftToReportAfterFixingThenFormatting(): void
    {
        $mago = new MagoWorkspace();
        $rules = ['symfony/control_structure_braces'];
        $sources = [
            'ElseCall' => '<?php if ($a) { x(); } else (g());',
            'ElseMethod' => '<?php if ($a) { x(); } else ($b)->run();',
            'Do' => '<?php do (g()); while ($a);',
        ];

        $formatted = $mago->format($mago->fix($sources, '8.1', $rules, safety: []), '8.1');

        self::assertSame(['ElseCall' => 0, 'ElseMethod' => 0, 'Do' => 0], $mago->report($formatted, '8.1', $rules));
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

    public function testKeepsTheNextStatementOutOfABodyAroundAParenthesis(): void
    {
        $this->assertKeepsBehaviour('always ', <<<'PHP'
            <?php

            function f($a, $b, $o)
            {
                if ($a) if ($b) echo 'f'; else ($o)->g();
                echo 'always ';
            }

            f(false, false, null);

            PHP);
        $this->assertKeepsBehaviour('ww', <<<'PHP'
            <?php

            function f($o)
            {
                $n = 0;
                if (false) do ($o)->g(); while (false);
                while ($n++ < 2 && print 'w');
            }

            f(null);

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

    public function testLeavesOutOnlyTheFixThatWouldBreakTheFile(): void
    {
        $program = <<<'PHP'
            <?php

            function f() { echo 'f'; }
            $a = true;
            $d = false;
            if ($a) echo 1 // c ?>
            <?php if ($a) f();
            while ($d) f();

            PHP;

        $this->assertKeepsBehaviour('1f', $program);
        $this->assertFixes(
            str_replace(
                ['if ($a) f();', 'while ($d) f();'],
                ['if ($a) { f(); }', 'while ($d) { f(); }'],
                $program,
            ),
            $program,
        );
    }

    public function testReportsEveryFixThatKeepsTheFileWhole(): void
    {
        $source = "<?php\n".str_repeat("if (\$a) echo 1 // c ?>\n<?php if (\$a) f();\n", 30);

        $reports = (new MagoWorkspace())->report(['Case' => $source], '8.1', ['symfony/control_structure_braces']);

        self::assertSame(30, $reports['Case']);
    }
}
