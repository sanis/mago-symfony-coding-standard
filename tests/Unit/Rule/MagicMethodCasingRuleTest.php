<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class MagicMethodCasingRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'magic_method_casing';
    }

    public function testLeavesPropertiesAndStaticCallsAlone(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                new $a->__GET();
                $a->__GET;
                A::__GET();

                PHP,
        );
    }
}
