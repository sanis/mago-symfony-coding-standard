<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

#[RequiresPhp('>= 8.5.0')]
final class PageMapTest extends TestCase
{
    /** @return iterable<string, array{PageItem}> */
    public static function items(): iterable
    {
        foreach ((new PageMap())->items() as $item) {
            yield $item->requirement => [$item];
        }
    }

    /** A claim that Mago rules check a requirement comes with proof. */
    #[DataProvider('items')]
    public function testTheClaimHolds(PageItem $item): void
    {
        if (null === $item->own) {
            self::assertNotSame([], $item->fixers);
            self::assertSame([], array_diff($item->fixers, array_keys((new RuleMap())->entries)));

            return;
        }

        if (!$item->own->status->isDone()) {
            self::assertNull($item->bad);
            self::assertTrue(Status::Planned === $item->own->status || '' !== $item->note);

            return;
        }

        self::assertNotNull($item->good, 'A claim needs an example.');
        self::assertNotNull($item->bad);
        $mago = new MagoWorkspace();

        self::assertSame(
            [0],
            array_values($mago->report(['Example' => $item->good], '8.5', $item->own->rules)),
        );
        foreach ($item->own->rules as $rule) {
            self::assertGreaterThan(0, $mago->report(['Example' => $item->bad], '8.5', [$rule])['Example'], $rule);
        }
    }
}
