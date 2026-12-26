<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class YodaStyleRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'yoda_style';
    }

    public function testPutsTheConstantSideFirst(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                $x = null === $a || 1 !== foo();

                PHP,
            <<<'PHP'
                <?php

                $x = $a === null || foo() !== 1;

                PHP,
        );
    }

    public function testLeavesComparisonsOfTwoVariableSides(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                $x = $a[0] === f($a);
                $y = $b == self::make($b);

                PHP,
        );
    }

    public function testKeepsAnAmpersandInAString(): void
    {
        $program = <<<'PHP'
            <?php

            const FOO = 'a&b';
            $a = 'a';
            $b = 'b';
            $x = ['id' => 'a'];
            var_export("$a&$b" === 'a&b');
            var_export("$a&$b" == FOO);
            var_export("{$a}&{$b}" == 'a&b');
            var_export("$x[id]&$b" !== '');

            PHP;

        $this->assertKeepsBehaviour('truetruetruetrue', $program);
        $this->assertFixes(
            str_replace(
                ['"$a&$b" === \'a&b\'', '"$a&$b" == FOO', '"{$a}&{$b}" == \'a&b\'', '"$x[id]&$b" !== \'\''],
                ['\'a&b\' === "$a&$b"', 'FOO == "$a&$b"', '\'a&b\' == "{$a}&{$b}"', '\'\' !== "$x[id]&$b"'],
                $program,
            ),
            $program,
        );
    }

    public function testKeepsTheOrderOfEvaluation(): void
    {
        $program = <<<'PHP'
            <?php

            class Counter
            {
                public $n = 0;

                public function next()
                {
                    return ++$this->n;
                }
            }

            $a = [5, 4];
            var_export(array_shift($a) === $a[0] + 1);

            $i = 0;
            $a = [9, -1];
            var_export($i++ === $a[$i] + 1);

            $o = new Counter();
            var_export($o->next() === $o->{"n"} + 0);

            $o = new Counter();
            $n = 'n';
            var_export($o->next() === $o->$n);

            PHP;

        $this->assertKeepsBehaviour('truetruetruetrue', $program);
        $this->assertAccepts($program);
    }

    public function testKeepsAKeywordApartFromTheValueSwappedNextToIt(): void
    {
        $this->assertKeepsBehaviour('truetrue', <<<'PHP'
            <?php

            const FOO = null;

            function isNull($a){return$a===null;}
            function isFoo($a){return$a===\FOO;}

            var_export(isNull(null));
            var_export(isFoo(null));

            PHP);
        $this->assertFixes(
            <<<'PHP'
                <?php

                $x = 1===$a or f();

                PHP,
            <<<'PHP'
                <?php

                $x = $a===1or f();

                PHP,
        );
    }

    public function testLeavesAComparisonWithAKeywordOnTheRight(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                $x = $a === include 'x';
                $z = 1 === $b;

                PHP,
            <<<'PHP'
                <?php

                $x = $a === include 'x';
                $z = $b === 1;

                PHP,
        );
    }

    public function testComparesWhatIsSpread(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                f(...null === $x ? [] : [$x]);
                $y = [...null === $x ? [] : $x];

                PHP,
            <<<'PHP'
                <?php

                f(...$x === null ? [] : [$x]);
                $y = [...$x === null ? [] : $x];

                PHP,
        );
        $this->assertAccepts(
            <<<'PHP'
                <?php

                f(...$x === $y ? [] : [$x]);

                PHP,
        );
    }
}
