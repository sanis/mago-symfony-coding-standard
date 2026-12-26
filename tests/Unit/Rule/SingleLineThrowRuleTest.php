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
        ], '8.3');

        self::assertSame($settled, $mago->format($settled, '8.3'));
        self::assertSame([], $mago->issues($settled, '8.3'));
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
