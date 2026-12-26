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
}
