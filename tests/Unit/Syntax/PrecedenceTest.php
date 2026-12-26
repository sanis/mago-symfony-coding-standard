<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Syntax;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Syntax\Precedence;
use Sanis\MagoSymfony\Syntax\Tokens;

/** The answers are those of the precedence table in PHP's manual. */
final class PrecedenceTest extends TestCase
{
    /** @return iterable<string, array{bool, string}> */
    public static function operandsOfAComparison(): iterable
    {
        foreach (['$a === $b', '$a != $b', '$a <=> $b', '$a & $b', '$a ^ $b', '$a | $b', '$a && $b', '$a || $b', '$a ?? $b', '$a ? 1 : 2'] as $code) {
            yield $code => [true, $code];
        }

        foreach (['$a = 1', '$a ??= f()', '$a .= $b', '$a += 1', 'yield $a', 'yield from $a', 'include $a', 'print $a', 'fn () => 1', '$a and $b', '$a xor $b', '$a or $b'] as $code) {
            yield $code => [true, $code];
        }

        foreach (['$a', '!$a', '(int) $a', '-$a', '$a . $b', '$a + 1', '$a < $b', '$a instanceof B', '$a?->b', 'f($a || $b)', '$a[$b ?? 0]', '"{$a}?="', 'function () { return 1 || 2; }'] as $code) {
            yield $code => [false, $code];
        }
    }

    #[DataProvider('operandsOfAComparison')]
    public function testKnowsTheOperandsThatNeedParentheses(bool $expected, string $code): void
    {
        $tokens = new Tokens('<?php '.$code);

        self::assertSame($expected, Precedence::needsParentheses($tokens, 1, count($tokens->all) - 1, Precedence::EQUALITY));
    }

    /** @return iterable<string, array{bool, int, string, string}> whether split, level, code before and after */
    public static function neighbours(): iterable
    {
        foreach (['!', '(int)', '@', '1 -', '$b .', '2 **', '$b <', '$b ==='] as $before) {
            yield $before.' before a comparison' => [true, Precedence::EQUALITY, $before, ';'];
        }

        foreach (['* 2', '. "x"', '<< 1', '< 1', '!= $b', 'instanceof B', '** 2', '[0]'] as $after) {
            yield $after.' after a comparison' => [true, Precedence::EQUALITY, '$x =', $after];
        }

        foreach (['&& $b', '?? $b', '? 1 : 2', 'and $b', ')', ';', ','] as $after) {
            yield $after.' leaves a comparison whole' => [false, Precedence::EQUALITY, 'return', $after];
        }

        // A member or a call takes the last operand before any operator does.
        foreach (['::X', '->p', '?->p', '()'] as $after) {
            yield $after.' after a comparison' => [true, Precedence::EQUALITY, '$x =', $after];
            yield $after.' after a cast' => [true, Precedence::CAST, '', $after];
            yield $after.' after a power' => [true, Precedence::POW, '', $after];
        }

        yield '** after a cast' => [true, Precedence::CAST, '', '** 2'];
        yield 'an offset after a cast' => [true, Precedence::CAST, '', '[0]'];
        yield 'instanceof after a cast' => [false, Precedence::CAST, '', 'instanceof B'];
        yield '** after a power' => [true, Precedence::POW, '', '** 2'];
        yield '* after a power' => [false, Precedence::POW, '', '* 2'];
    }

    #[DataProvider('neighbours')]
    public function testKnowsTheNeighboursThatSplitAnExpression(bool $expected, int $level, string $before, string $after): void
    {
        $tokens = new Tokens('<?php '.$before.' x '.$after);
        $x = (int) array_search('x', array_column($tokens->all, 'text'), true);

        self::assertSame($expected, Precedence::splits($tokens, $tokens->previous($x), $tokens->next($x), $level));
    }
}
