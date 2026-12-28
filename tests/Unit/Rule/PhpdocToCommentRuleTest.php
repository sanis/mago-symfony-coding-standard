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

                /** @var A $q */
                echo (fn ((A&B)|null $q) => 1)($x);

                /** @var A $q */
                print (function (null|(A&B) &$q) {})($x);

                $z = $a ? f() : /** text */ (set & B) | 1;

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

                /* @var Foo $x */
                echo (A & B) | $x;

                function f(/* text */ (Set&Countable)|null $y)
                {
                }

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

                /** @var Foo $x */
                echo (A & B) | $x;

                function f(/** text */ (Set&Countable)|null $y)
                {
                }

                PHP,
        );
    }

    public function testTellsATraitUseAsPhpCsFixerDoes(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                $a = 1;

                foo(new class(function () {}) {
                    /** Bar. */
                    use Bar;
                });

                foo(new class($a->{'b'}) {
                    /** Bar. */
                    use Bar;
                });

                class Foo
                {
                    public function bar()
                    {
                        foo(new class(function () {}) {
                            /** Bar. */
                            use Bar;
                        });

                        return function () /* Baz. */ use ($a) {};
                    }
                }

                PHP,
            <<<'PHP'
                <?php

                $a = 1;

                foo(new class(function () {}) {
                    /** Bar. */
                    use Bar;
                });

                foo(new class($a->{'b'}) {
                    /** Bar. */
                    use Bar;
                });

                class Foo
                {
                    public function bar()
                    {
                        foo(new class(function () {}) {
                            /** Bar. */
                            use Bar;
                        });

                        return function () /** Baz. */ use ($a) {};
                    }
                }

                PHP,
        );
    }
}
