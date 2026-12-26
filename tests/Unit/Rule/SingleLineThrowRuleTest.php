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

                function check(array $missing, int $code): void
                {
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
