<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

final class SingleLineThrowRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'single_line_throw';
    }

    public function testJoinsTheLines(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                throw new E('a', /* b */1);

                PHP,
            <<<'PHP'
                <?php

                throw new E(
                    'a', // b
                    1
                );

                PHP,
        );
    }

    public function testLeavesACommentThatWouldEndTooEarly(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                throw new E(
                    // a */ b
                    1
                );

                PHP,
        );
    }

    public function testLeavesWhatTheFormatterWouldBreakAgain(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                throw new E(f(function ($item) {
                    return $item;
                }));
                throw new E(match ($a) {
                    default => 'b',
                });
                throw new E(match (true) {
                    get($a) => 1,
                    default => 2,
                });
                throw new E(new class {
                    public $a;
                });
                throw new E(
                    1, // why
                );
                throw new E([
                    1,
                    /* why */
                ]);
                throw new E(
                    // why
                );
                throw new E([
                    'a' => 1, // why
                    'b' => 2,
                ]);
                throw new E([
                    1 /* why */,
                    2,
                ]);
                throw new E([
                    1,
                    // why
                    2,
                ]);
                throw new E(array(
                    1, /* why */
                    2,
                ));
                throw new E( // why
                    'a',
                );
                throw new class( // why
                    1,
                ) {};
                throw new E(exit( // why
                    1,
                ));
                throw new E(
                    /**
                     * why
                     */
                    'a',
                );
                throw new E('a'
                    /**
                     * why
                     */
                    .'b');
                throw new E(#[A] function () {});
                throw new E(#[A] static function () {});
                throw new E(new #[A] class {});
                throw new #[A] class(1) {};
                throw $a
                    ? new class(1) {}
                    : $b;
                throw $a
                    ? new class {}
                    : $b;
                throw $a
                    ? match ($b) {
                        default => 1,
                    }
                    : $c;
                throw $a
                    ? $b
                    : match ($c) {
                        1 => $c,
                        default => $d,
                    };
                throw $a
                    ? $b
                    : function () {
                        return 1;
                    };
                throw new E(fn (#[A]
                    #[B] $x) => 1);
                throw new E(#[A]
                    #[B] fn () => 1);
                throw new E(
                    <<<EOT
                    a
                    EOT,
                    ['name' => $name]
                );
                throw new E(
                    $strict ? <<<EOT
                    a
                    EOT : 'b'
                );
                throw new E(
                    $strict ? 'a
                    b' : 'c'
                );
                throw new E(
                    "a
                    $b",
                    'c
                    d'
                );
                throw new E(
                    $t->trans($many ? 'a' : 'b', ['c' => 1, 'd' => 2])
                );

                PHP,
        );
    }

    public function testJoinsWhatOnlyLooksLikeWhatTheFormatterBreaks(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                throw new E(1, /* why */2);
                throw new E(/* why */'a');
                throw new E(#[A] fn () => 1);
                throw $a ? $b : new class(1) {};
                throw $a ?: function () {};
                throw new E($a ? Foo::class : Bar::class, ['b' => 1]);
                throw new E($a ? 'b' : 'c', fn() => 1, fn() => 2);

                PHP,
            <<<'PHP'
                <?php

                throw new E(
                    1, // why
                    2
                );
                throw new E(
                    // why
                    'a'
                );
                throw new E(
                    #[A] fn () => 1
                );
                throw $a
                    ? $b
                    : new class(1) {};
                throw $a
                    ?: function () {};
                throw new E(
                    $a ? Foo::class : Bar::class,
                    ['b' => 1]
                );
                throw new E(
                    $a ? 'b' : 'c',
                    fn() => 1,
                    fn() => 2
                );

                PHP,
        );
    }

    public function testWritesNoLineLongerThanThePrintWidth(): void
    {
        $lines = static fn (string $message): string => "<?php\n\nthrow new E(\n    '".$message."',\n    \$a\n);\n";
        // `throw new E('', $a);` takes 20 of the 1000 columns.
        $fits = str_repeat('x', 980);

        $this->assertFixes("<?php\n\nthrow new E('".$fits."', \$a);\n", $lines($fits));
        $this->assertAccepts($lines($fits.'x'));
        $this->assertAccepts($lines(str_repeat('語', 491)));
    }

    public function testMeasuresTheLinesOfAMultiLineStringOneByOne(): void
    {
        $message = str_repeat(str_repeat('y', 50)."\n", 28);
        $heredoc = "<<<EOT\n".$message.'EOT';

        $this->assertFixes(
            "<?php\n\nthrow new E('a', ".$heredoc.", 1);\nf(throw new E('x'), '".$message."');\n",
            "<?php\n\nthrow new E(\n    'a',\n    ".$heredoc.",\n    1\n);\nf(throw new E(\n    'x'\n), '".$message."');\n",
        );
    }

    public function testJoinsAThrowInATernaryOnlyUpToTheColon(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                return null === $user
                    ? throw new LogicException('No user.')
                    : $user;

                PHP,
        );
        $this->assertFixes(
            <<<'PHP'
                <?php

                return null === $user
                    ? throw new LogicException('No user.')
                    : $user;

                PHP,
            <<<'PHP'
                <?php

                return null === $user
                    ? throw new LogicException(
                        'No user.'
                    )
                    : $user;

                PHP,
        );
    }

    public function testJoinsWhatTheFormatterKeepsOnOneLine(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                throw new E(function () {}, fn($a) => $a, Foo::class, 1 /* why */);

                PHP,
            <<<'PHP'
                <?php

                throw new E(
                    function () {},
                    fn($a) => $a,
                    Foo::class,
                    1 // why
                );

                PHP,
        );
    }

    public function testFixingAndFormattingSettle(): void
    {
        $mago = new MagoWorkspace();
        $settled = $mago->recipe([
            'Throwing' => <<<'PHP'
                <?php

                declare(strict_types=1);

                function check(array $missing, int $code, ?string $name, object $place): void
                {
                    if (3 === $code) {
                        throw new \InvalidArgumentException(strtr('No "{name}" in {place}.', [
                            '{name}' => $name, // user input
                            '{place}' => 'here',
                        ]));
                    }

                    if (4 === $code) {
                        throw new \RuntimeException( // why
                            'four',
                        );
                    }

                    if (5 === $code) {
                        throw new \RuntimeException(
                            /**
                             * why
                             */
                            'five',
                        );
                    }

                    if (6 === $code) {
                        throw new \RuntimeException('six'
                            /**
                             * why
                             */
                            .$name);
                    }

                    if (7 === $code) {
                        throw new \RuntimeException($place->wrap(#[Why] function (): void {}));
                    }

                    if (8 === $code) {
                        throw new \RuntimeException($place->wrap(new #[Why] class {}));
                    }

                    if (9 === $code) {
                        throw $name
                            ? new class(1) extends \RuntimeException {}
                            : $place;
                    }

                    if (11 === $code) {
                        $place->wrap(null === $name
                            ? throw new \RuntimeException('No name.')
                            : $name);
                    }

                    if (12 === $code) {
                        throw $name
                            ? $place
                            : match ($code) {
                                1 => $place,
                                default => $name,
                            };
                    }

                    if (13 === $code) {
                        throw new \RuntimeException($place->wrap(fn (#[Why]
                        #[Also] int $x): int => $x));
                    }

                    if (14 === $code) {
                        throw new \RuntimeException(<<<EOT
                            No $name.
                            Try again.
                            EOT, ['name' => $name]);
                    }

                    if (15 === $code) {
                        throw new \RuntimeException($name ? <<<EOT
                            No name.
                            Try again.
                            EOT : 'Short');
                    }

                    if (16 === $code) {
                        throw new \RuntimeException($place->trans(
                            $name ? 'many' : 'one',
                            ['name' => $name, 'type' => 'user'],
                        ), ['name' => $name]);
                    }

                    if (10 === $code) {
                        throw new \RuntimeException('xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx', $code.'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
                    }

                    if ([] !== $missing) {
                        throw new \InvalidArgumentException(implode(', ', array_map(function (object $item): string {
                            return $item::class;
                        }, $missing)));
                    }

                    if (1 === $code) {
                        throw new \RuntimeException(match ($code) {
                            1 => 'one',
                            default => 'other',
                        });
                    }

                    if (2 === $code) {
                        throw new \RuntimeException((new class {
                            public string $name = 'two';
                        })->name);
                    }

                    throw new \RuntimeException(
                        'other',
                        $code, // why
                    );
                }

                PHP,
            'Message' =>
                "<?php\n\ndeclare(strict_types=1);\n\nthrow new \\RuntimeException(\n    <<<EOT\n"
                    .str_repeat(str_repeat('y', 50)."\n", 28)
                    ."EOT,\n    1,\n);\n",
        ], '8.3');

        self::assertSame($settled, $mago->format($settled, '8.3'));
        // The messages are cut to the lengths the cases need and end in no dot.
        self::assertSame([], array_values(array_diff($mago->issues($settled, '8.3'), ['symfony/exception_message_dot'])));
    }

    public function testPassesOverTheBraceOfADynamicMember(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                throw $this->{$m}(1, 2);
                throw $this?->{'a'.$m}(1);
                throw $f->{'x'}->create(1);
                throw new $this->{$m}(1);
                throw $e::{$m}(
                    1
                );

                PHP,
            <<<'PHP'
                <?php

                throw $this->{$m}(
                    1,
                    2
                );
                throw $this?->{'a'.$m}(
                    1
                );
                throw $f->{'x'}->create(
                    1
                );
                throw new $this->{$m}(
                    1
                );
                throw $e::{$m}(
                    1
                );

                PHP,
        );
    }
}
