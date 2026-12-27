<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/**
 * The rules that replace a call with an expression that is not one, where only a
 * call can stand: behind `&`, returned by reference, or after `clone`.
 */
final class ReferencedAndClonedCallsTest extends TestCase
{
    /** @return iterable<string, array{string, string}> rule and code */
    public static function leftAlone(): iterable
    {
        $calls = [
            'dir_constant' => 'dirname(__FILE__)',
            'error_suppression' => 'trigger_error(\'a\', E_USER_DEPRECATED)',
            'function_to_constant' => 'pi()',
            'get_class_to_class_keyword' => 'get_class($a)',
            'is_null' => 'is_null($a)',
            'modernize_types_casting' => 'intval($a)',
            'no_useless_sprintf' => 'sprintf($a)',
            'pow_to_exponentiation' => 'pow($a, 2)',
        ];
        foreach ($calls as $rule => $call) {
            yield "$rule assigned by reference" => [$rule, "\$x = &$call; \$y = [&\\$call];"];
            yield "$rule cloned" => [$rule, "\$x = clone $call; \$y = clone/* c */($call);"];
            yield "$rule returned by reference" => [$rule, "function &f(\$a) { return $call; }"];
        }

        yield 'string_length_to_empty' => ['string_length_to_empty', '$x = &\strlen($a) > 0; $y = clone strlen($a) === 0;'];
        yield 'modernize_strpos' => ['modernize_strpos', '$x = &strpos($a, $b) !== 0; $y = clone strpos($a, $b) === 0;'];
        yield 'a method returning by reference' => ['modernize_types_casting', 'class A { public function &f($a) { if ($a) { return (intval($a)); } } }'];
        yield 'a closure returning by reference' => ['modernize_types_casting', '$f = function &($a) use ($b): int { return intval($a); };'];
        yield 'an arrow function returning by reference' => ['modernize_types_casting', '$f = fn &(int $a): int => intval($a);'];
    }

    #[DataProvider('leftAlone')]
    public function testLeavesThemAlone(string $rule, string $code): void
    {
        $mago = new MagoWorkspace();

        self::assertSame(0, $mago->report(['Case' => "<?php\n".$code."\n"], '8.1', ['symfony/'.$rule])['Case']);
    }

    /** @return iterable<string, array{string, string, string}> rule, code and fixed code */
    public static function fixed(): iterable
    {
        yield 'a bitwise and' => ['modernize_types_casting', '$x = $a & intval($b);', '$x = $a & (int) $b;'];
        yield 'more than the call returned by reference' => ['string_length_to_empty', 'function &f($a) { return strlen($a) === 0; }', 'function &f($a) { return $a === \'\'; }'];
        yield 'more than the call in an arrow function' => ['string_length_to_empty', '$f = fn &($a) => strlen($a) === 0;', '$f = fn &($a) => $a === \'\';'];
        yield 'a closure inside a function returning by reference' => ['modernize_types_casting', 'function &f() { return g(function ($a) { return intval($a); }); }', 'function &f() { return g(function ($a) { return (int) $a; }); }'];
        yield 'after a function returning by reference' => ['modernize_types_casting', 'function &f() {} function g($a) { return intval($a); }', 'function &f() {} function g($a) { return (int) $a; }'];
        yield 'a power inside one that stays' => ['pow_to_exponentiation', '$x = &pow(pow($a, 2), 3);', '$x = &pow($a** 2, 3);'];
        yield 'a cast that is the base of a power that stays' => ['modernize_types_casting', '$x = &pow(intval($a), 2);', '$x = &pow((int) $a, 2);'];
    }

    #[DataProvider('fixed')]
    public function testFixesWhatOnlyLooksAlike(string $rule, string $code, string $fixed): void
    {
        $mago = new MagoWorkspace();

        self::assertSame(
            "<?php\n".$fixed."\n",
            $mago->fix(['Case' => "<?php\n".$code."\n"], '8.1', ['symfony/'.$rule], safety: ['--potentially-unsafe'])['Case'],
        );
    }
}
