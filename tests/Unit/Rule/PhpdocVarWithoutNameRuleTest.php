<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class PhpdocVarWithoutNameRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'phpdoc_var_without_name';
    }

    public function testDoesNotCountBracketsInsideStrings(): void
    {
        $code = <<<'PHP'
            <?php

            foo(new class {
                function m($a)
                {
                    return "Error ($a)";
                }

                /** @var int%s */
                public $x;
            });

            PHP;

        $this->assertFixes(sprintf($code, ''), sprintf($code, ' $x'));
    }
}
