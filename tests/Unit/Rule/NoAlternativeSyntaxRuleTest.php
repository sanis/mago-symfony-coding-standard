<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class NoAlternativeSyntaxRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'no_alternative_syntax';
    }

    public function testWritesBraces(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                if ($a) {
                    f();
                } else {
                    g();
                }

                PHP,
            <<<'PHP'
                <?php

                if ($a):
                    f();
                else:
                    g();
                endif;

                PHP,
        );
    }
}
