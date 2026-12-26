<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class MagicConstantCasingRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'magic_constant_casing';
    }

    public function testLeavesMembersAlone(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                A::__line__;
                $a->__dir__;
                A::Class();

                PHP,
        );
    }
}
