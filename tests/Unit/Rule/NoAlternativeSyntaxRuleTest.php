<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rule\NoAlternativeSyntaxRule;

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

    public function testEachBlockIsOneFix(): void
    {
        $code = new Code(<<<'PHP'
            <?php

            if ($a):
                foreach ($b as $c): endforeach;
            elseif ($d):
            else:
            endif;

            PHP);
        (new \ReflectionMethod(NoAlternativeSyntaxRule::class, 'apply'))->invoke(new NoAlternativeSyntaxRule(), $code);

        self::assertCount(2, $code->groups());
    }
}
