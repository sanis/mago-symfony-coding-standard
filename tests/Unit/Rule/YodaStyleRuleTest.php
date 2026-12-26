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
}
