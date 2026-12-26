<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class PhpdocToCommentRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'phpdoc_to_comment';
    }

    public function testKeepsDocblocksThatDocumentSomething(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                $a = 1;

                /** @var int $x */
                [$x] = $y;

                /** @var int $z */
                foreach ($y as [$z]) {
                }

                class Foo
                {
                    /** Bar. */
                    use Bar;

                    /** @var int */
                    private(set) int $a;
                }

                PHP,
        );
    }

    public function testLeavesACommentItCannotRewrite(): void
    {
        $this->assertAccepts("<?php\n\n\$a = 1;\n\n/***/\nfoo();\n");
    }
}
