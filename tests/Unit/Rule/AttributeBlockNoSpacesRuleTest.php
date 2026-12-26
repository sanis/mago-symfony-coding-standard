<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class AttributeBlockNoSpacesRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'attribute_block_no_spaces';
    }

    public function testLeavesListsThatTheFormatterKeepsBrokenAlone(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                #[
                    A,
                    B(
                        1,
                    ),
                ]
                class C {}

                #[
                    // a comment
                    A,
                ]
                class D {}

                #[
                    A,
                    // a comment
                    B,
                ]
                class E {}

                PHP,
        );
    }

    public function testFixesListsThatTheFormatterJoins(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                #[A,
                    B,]
                class C {}

                #[A(
                        1,
                    )]
                class D {}

                #[A(1,
                    2), B]
                class E {}

                PHP,
            <<<'PHP'
                <?php

                #[
                    A,
                    B,
                ]
                class C {}

                #[
                    A(
                        1,
                    )
                ]
                class D {}

                #[
                    A(1,
                    2), B]
                class E {}

                PHP,
        );
    }
}
