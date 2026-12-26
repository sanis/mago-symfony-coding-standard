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

    public function testKeepsAnElseWithItsIf(): void
    {
        $this->assertKeepsBehaviour(',yyy,zx,', <<<'PHP'
            <?php

            function f($a, $b, $c)
            {
                if ($a) if ($b): echo 'x'; endif; else echo 'y';
                if ($a) if ($b): echo 'x'; elseif ($c): echo 'z'; endif; else echo 'y';
                if ($a) foreach ([$b, $c] as $d) if ($d): echo 'x'; endif; else echo 'y';
                if ($a) if ($b): if ($c): endif; elseif ($c): echo ''; endif; else echo '';
                echo ',';
            }

            f(true, false, false);
            f(false, false, false);
            f(true, false, true);

            PHP);
    }

    public function testWritesBracesBeforeAnAlternativeElse(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                if ($a) { if ($b) { x(); } } else { y(); }

                PHP,
            <<<'PHP'
                <?php

                if ($a): if ($b): x(); endif; else: y(); endif;

                PHP,
        );
    }
}
