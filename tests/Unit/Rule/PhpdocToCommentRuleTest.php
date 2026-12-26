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

    public function testKeepsDocblocksNamingAVariableBeforeTheSearchEnds(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                $a = 1;

                /** @var string $b */
                echo "Error ($a)".$b;

                /** @var Foo $x */
                echo (new Foo)->bar($x);

                /** @var int $b */
                [$a[0], $b] = $z;

                /** @var int $b */
                ['k' => [$a], $b] = $z;

                ["k ($x)" => $q, /** @var int $b */ [$b]] = $z;

                if ($a) {
                }

                /** @var int $b */
                [$b] = $z;

                PHP,
        );
    }

    public function testRewritesDocblocksAsPhpCsFixerDoesAroundLists(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                $a = 1;

                /* @var int $b */
                [[$a], $b] = $z;

                /* @var int $b */
                [, [$a], $b] = $z;

                foreach ($z as /* @var int $b */ [[$a], $b]) {
                }

                if ($q) /* @var int $b */ [$b] = $z;

                /* @var Foo $x */
                echo \strlen(new Foo).$x;

                PHP,
            <<<'PHP'
                <?php

                $a = 1;

                /** @var int $b */
                [[$a], $b] = $z;

                /** @var int $b */
                [, [$a], $b] = $z;

                foreach ($z as /** @var int $b */ [[$a], $b]) {
                }

                if ($q) /** @var int $b */ [$b] = $z;

                /** @var Foo $x */
                echo \strlen(new Foo).$x;

                PHP,
        );
    }

    public function testLeavesACommentItCannotRewrite(): void
    {
        $this->assertAccepts("<?php\n\n\$a = 1;\n\n/***/\nfoo();\n");
    }
}
