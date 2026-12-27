<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

final class ArrayPushRuleTest extends TestCase
{
    /** @return iterable<string, array{string}> a first argument `[]` cannot follow */
    public static function noTargets(): iterable
    {
        $targets = ['[1, 2]', '[$a][0]->b', '($a ?: $b)', '([1])', 'B', '\B', 'B[0]', 'A::B', '$a::B', 'A::B[0]', 'A::{\'b\'}', 'A::class', 'f(...)', '$a(...)', '$a->b(...)', 'A::b(...)'];
        foreach ($targets as $target) {
            yield $target => [$target];
        }
    }

    #[DataProvider('noTargets')]
    public function testLeavesWhatCannotBeAppendedTo(string $target): void
    {
        $mago = new MagoWorkspace();

        self::assertSame(0, $mago->report(['Case' => "<?php\narray_push($target, 1);\n"], '8.1', ['symfony/array_push'])['Case']);
    }

    /** @return iterable<string, array{string}> */
    public static function targets(): iterable
    {
        $targets = ['$a', '$$a', '${\'a\'}[0]', '$a->{\'b\'}', '$a->$b', 'A::$b[0]', '$a::$b', 'A::B->c', 'B->c', 'A::b()->c', '$a->b()', '$a()', 'f()[0]'];
        foreach ($targets as $target) {
            yield $target => [$target];
        }
    }

    #[DataProvider('targets')]
    public function testAppendsToTheRest(string $target): void
    {
        $mago = new MagoWorkspace();

        self::assertSame(
            "<?php\n{$target}[] = 1;\n",
            $mago->fix(['Case' => "<?php\narray_push($target, 1);\n"], '8.1', ['symfony/array_push'], safety: ['--potentially-unsafe'])['Case'],
        );
    }
}
