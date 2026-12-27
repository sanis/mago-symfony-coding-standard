<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The rules of the second half of the global function calls. PHP-CS-Fixer's own
 * cases run in the compatibility harness; these cover what it does not try.
 */
final class RemainingFunctionCallRulesTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> rule, code and fixed code */
    public static function fixes(): iterable
    {
        yield 'combine_nested_dirname' => ['combine_nested_dirname', '$x = dirname(\dirname(dirname($a), 2));', '$x = dirname($a, 4);'];
        yield 'dirname of a level in a variable' => ['combine_nested_dirname', '$x = dirname(dirname(dirname($a, $l)));', '$x = dirname(dirname($a, $l), 2);'];
        yield 'dir_constant' => ['dir_constant', '$x = dirname(__FILE__).\'/a\';', '$x = __DIR__.\'/a\';'];
        yield 'dir_constant right before a keyword' => ['dir_constant', '$x = dirname(__file__)or die();', '$x = __DIR__ or die();'];
        yield 'ereg_to_preg' => ['ereg_to_preg', '$x = \ereg(\'a/b\', $s);', '$x = \preg_match(\'#a/b#D\', $s);'];
        yield 'error_suppression' => ['error_suppression', 'trigger_error(\'a\', \E_USER_DEPRECATED);', '@trigger_error(\'a\', \E_USER_DEPRECATED);'];
        yield 'error_suppression of a named level' => ['error_suppression', 'trigger_error(\'a\', error_level: E_USER_DEPRECATED);', '@trigger_error(\'a\', error_level: E_USER_DEPRECATED);'];
        yield 'fopen_flag_order' => ['fopen_flag_order', '$x = fopen($f, \'bw+\');', '$x = fopen($f, \'w+b\');'];
        yield 'fopen_flags' => ['fopen_flags', '$x = fopen($f, \'w+bt\', false);', '$x = fopen($f, \'w+\', false);'];
        yield 'function_to_constant' => ['function_to_constant', '$x = pi() + \pi(); $y = phpversion().php_sapi_name();', '$x = M_PI + \M_PI; $y = PHP_VERSION.PHP_SAPI;'];
        yield 'function_to_constant right before a keyword' => ['function_to_constant', '$x = pi()or die();', '$x = M_PI or die();'];
        yield 'function_to_constant in a class' => ['function_to_constant', 'class A { function f() { return [\get_class(), get_class(($this)), get_called_class()]; } }', 'class A { function f() { return [self::class, static::class, static::class]; } }'];
        yield 'get_class in an anonymous class in a function' => ['function_to_constant', 'function f() { return new class { function g() { return get_class(); } }; }', 'function f() { return new class { function g() { return self::class; } }; }'];
        yield 'get_class in a bound closure in a function' => ['function_to_constant', 'function f($o) { return \\Closure::bind(function () { return get_class($this); }, $o, $o)(); }', 'function f($o) { return \\Closure::bind(function () { return static::class; }, $o, $o)(); }'];
        yield 'get_class in other scopes in a function' => ['function_to_constant', 'function f() { $a = static function () { return get_called_class(); }; $b = fn (): string => $c ? trim(get_class()) : get_class($this); return new class { public $p { get => get_class($this); } }; }', 'function f() { $a = static function () { return static::class; }; $b = fn (): string => $c ? trim(self::class) : static::class; return new class { public $p { get => static::class; } }; }'];
        yield 'get_class_to_class_keyword' => ['get_class_to_class_keyword', 'return(\get_class((($a))));', 'return($a::class);'];
        yield 'implode_call' => ['implode_call', '$x = implode($a->b(1, \'c\'), \', \');', '$x = implode(\', \', $a->b(1, \'c\'));'];
        yield 'implode_call of one argument' => ['implode_call', '$x = \implode(array_keys($a));', '$x = \implode(\'\', array_keys($a));'];
        yield 'no_useless_sprintf' => ['no_useless_sprintf', '$x = sprintf($a); echo(sprintf(1));', '$x = $a; echo(1);'];
        yield 'sprintf of an expression between brackets' => ['no_useless_sprintf', 'f(sprintf($a.$b), [sprintf($c ?: $d)]); $x = sprintf($e.$f);', 'f($a.$b, [$c ?: $d]); $x = $e.$f;'];
        yield 'sprintf of an expression next to an operator' => ['no_useless_sprintf', '$x = \'a\'.sprintf($b ?: $c); $y = !sprintf($d && $e); $z = $f - sprintf(-1);', '$x = \'a\'.($b ?: $c); $y = !($d && $e); $z = $f - (-1);'];
        yield 'sprintf of a weak operator after =' => ['no_useless_sprintf', '$x = sprintf($a and $b);', '$x = ($a and $b);'];
        yield 'sprintf of a number next to a concatenation' => ['no_useless_sprintf', '$x = \'a\'.sprintf(1).sprintf(2.5).\'b\';', '$x = \'a\'. 1 . 2.5 .\'b\';'];
        yield 'nested sprintf' => ['no_useless_sprintf', '$x = \'a\'.sprintf(sprintf($b ?? \'c\'));', '$x = \'a\'.($b ?? \'c\');'];
        yield 'function_to_constant after a bitwise and' => ['function_to_constant', '$x = $a & pi();', '$x = $a & M_PI;'];
        yield 'function_to_constant of an imported global constant' => ['function_to_constant', 'namespace N; use const PHP_VERSION; $x = phpversion();', 'namespace N; use const PHP_VERSION; $x = PHP_VERSION;'];
        yield 'function_to_constant where a const only reads the constant' => ['function_to_constant', 'const TAU = 2 * M_PI; $x = pi();', 'const TAU = 2 * M_PI; $x = M_PI;'];
        yield 'function_to_constant of a constant imported under another name' => ['function_to_constant', 'use const PHP_VERSION as X; $x = phpversion();', 'use const PHP_VERSION as X; $x = PHP_VERSION;'];
        yield 'sprintf after a compound assignment' => ['no_useless_sprintf', '$x .= sprintf(\'a\'.$b); $y ??= sprintf($c ?: $d);', '$x .= \'a\'.$b; $y ??= $c ?: $d;'];
        yield 'sprintf of a weak operator after a compound assignment' => ['no_useless_sprintf', '$x .= sprintf($a and $b);', '$x .= ($a and $b);'];
        yield 'sprintf of a static member' => ['no_useless_sprintf', 'return sprintf(static::A.\'b\');', 'return static::A.\'b\';'];
        yield 'function_to_constant where only a class is imported under the name' => ['function_to_constant', 'namespace N; use Foo\\{PHP_VERSION, const BAR}; $x = phpversion();', 'namespace N; use Foo\\{PHP_VERSION, const BAR}; $x = PHP_VERSION;'];
        yield 'function_to_constant of a global constant imported in a list' => ['function_to_constant', 'namespace N; use const BAR, PHP_VERSION; $x = phpversion();', 'namespace N; use const BAR, PHP_VERSION; $x = PHP_VERSION;'];
        yield 'sprintf in every arm of a match' => ['no_useless_sprintf', '$x = match ($y) { 1 => sprintf(\'a\'.$b), default => sprintf(\'c\'.$b) };', '$x = match ($y) { 1 => \'a\'.$b, default => \'c\'.$b };'];
        yield 'sprintf as a named argument and an array key' => ['no_useless_sprintf', 'f(a: sprintf(\'a\'.$b)); $x = [sprintf(\'c\'.$d) => 1];', 'f(a: \'a\'.$b); $x = [\'c\'.$d => 1];'];
        yield 'sprintf after case, yield, print and require' => ['no_useless_sprintf', 'switch ($x) { case sprintf(\'a\'.$b): break; } function f() { yield sprintf(\'c\'.$d); } print sprintf(\'e\'.$g); require sprintf(__DIR__.\'/h\');', 'switch ($x) { case \'a\'.$b: break; } function f() { yield \'c\'.$d; } print \'e\'.$g; require __DIR__.\'/h\';'];
        yield 'sprintf in a ternary branch after a constant' => ['no_useless_sprintf', '$x = $c ? D : sprintf($a ?: $b);', '$x = $c ? D : ($a ?: $b);'];
        yield 'sprintf of a weak operator after => and before it' => ['no_useless_sprintf', 'function f() { yield \'k\' => sprintf($a and $b); return [sprintf(yield $c) => 1]; }', 'function f() { yield \'k\' => ($a and $b); return [(yield $c) => 1]; }'];
        yield 'sprintf of an interpolated string' => ['no_useless_sprintf', '$x = \'a\'.sprintf("b $c");', '$x = \'a\'."b $c";'];
        yield 'sprintf of a magic constant' => ['no_useless_sprintf', '$x = \'a\'.sprintf(__CLASS__).sprintf(__DIR__);', '$x = \'a\'.__CLASS__.__DIR__;'];
        yield 'sprintf in a short echo tag' => ['no_useless_sprintf', '?><?= sprintf($a.$b) ?>', '?><?= $a.$b ?>'];
    }

    #[DataProvider('fixes')]
    public function testFixesAsAPotentiallyUnsafeChange(string $rule, string $code, string $fixed): void
    {
        $batch = RuleBatch::of(__METHOD__, static function (): iterable {
            foreach (self::fixes() as [$name, $before, $after]) {
                yield [$name, "<?php\n".$before."\n"];
                yield [$name, "<?php\n".$after."\n"];
            }
        });
        $code = "<?php\n".$code."\n";
        $fixed = "<?php\n".$fixed."\n";

        self::assertSame($code, $batch->fixed($rule, $code, safety: []));
        self::assertSame($fixed, $batch->fixed($rule, $code, safety: ['--potentially-unsafe']));
        self::assertSame(0, $batch->reported($rule, $fixed));
    }

    /** @return iterable<string, array{string, string}> rule and code */
    public static function lookAlikes(): iterable
    {
        yield 'dirname of no plain level' => ['combine_nested_dirname', '$x = dirname(dirname($a), 0x2); $y = dirname(dirname($a, 010)); $z = dirname(dirname($a), 0);'];
        yield 'dirname of a named argument' => ['combine_nested_dirname', '$x = dirname(dirname(path: $a));'];
        yield 'dir_constant of more than the file' => ['dir_constant', '$x = dirname(__FILE__.__FILE__); $y = dirname(path: __FILE__); $z = dirname(__FILE__, 2);'];
        yield 'ereg_to_preg of no plain pattern' => ['ereg_to_preg', '$x = ereg($p, $s); $y = ereg(\'a\'.$p, $s); $z = ereg(\'a\', string: $s);'];
        yield 'ereg_to_preg where the file declares the name' => ['ereg_to_preg', 'function split($a, $b) {} split(\'a\', \'b\');'];
        yield 'ereg_to_preg where the new name is imported' => ['ereg_to_preg', 'namespace N; use function Foo\preg_match; ereg(\'a\', $s);'];
        yield 'error_suppression of another level' => ['error_suppression', 'trigger_error(E_USER_DEPRECATED); trigger_error(\'a\', $b ? E_USER_WARNING : E_USER_DEPRECATED); trigger_error(\'a\', Foo\E_USER_DEPRECATED); trigger_error(\'a\', A::E_USER_DEPRECATED);'];
        yield 'fopen_flag_order that would lose the mode' => ['fopen_flag_order', '$x = fopen($f, \'we\'); $y = fopen($f, \'r+e\');'];
        yield 'fopen_flags that would leave no mode' => ['fopen_flags', '$x = fopen($f, \'t\'); $y = fopen($f, mode: \'rt\');'];
        yield 'function_to_constant where the constant is declared' => ['function_to_constant', 'namespace N; const M_PI = 3; use const Foo\VERSION as PHP_VERSION; $x = pi().phpversion();'];
        yield 'function_to_constant before a member or a call' => ['function_to_constant', 'class A { function f() { return [phpversion()(), get_class()::X, pi()::X]; } }'];
        yield 'get_class in a function outside classes' => ['function_to_constant', 'function f() { return [get_class(), get_called_class()]; }'];
        yield 'get_class in a function after a closure or an arrow function' => ['function_to_constant', 'function f($c) { g(function () {}, fn () => 1, get_class()); $a = $c ? fn () => 1 : get_class(); return [fn () => 1, get_called_class()]; }'];
        yield 'get_class_to_class_keyword before a call' => ['get_class_to_class_keyword', '$x = get_class($a)(); $y = get_class($a)::make(); $z = get_class(object: $a); $w = get_class($a,);'];
        yield 'implode_call of no single string' => ['implode_call', 'implode($a, \',\'.$b); implode(\'a\'.$c, \',\'); implode(...$d); implode(pieces: $e); implode($f, glue: \',\');'];
        yield 'sprintf of a percent sign' => ['no_useless_sprintf', '$x = sprintf(\'100%%\'); $y = sprintf("$a %s"); $z = sprintf("\x25%"); $w = sprintf($b.\'%%\'); $v = sprintf("\\045\\045");'];
        yield 'sprintf of no plain argument' => ['no_useless_sprintf', '$x = sprintf(format: \'a\'); $y = sprintf(...$b);'];
        yield 'sprintf before a member or a call' => ['no_useless_sprintf', '$x = sprintf($a->b)(); $y = sprintf($c)[0]; $z = sprintf($d)::E;'];
        yield 'dir_constant assigned by reference' => ['dir_constant', '$x = &dirname(__FILE__);'];
        yield 'function_to_constant assigned by reference' => ['function_to_constant', '$x = &pi(); $y = [&phpversion()];'];
        yield 'get_class_to_class_keyword assigned by reference' => ['get_class_to_class_keyword', '$x = &get_class($a);'];
        yield 'sprintf assigned by reference' => ['no_useless_sprintf', '$x = &sprintf($a); $y = [1 => &sprintf(\'b\')];'];
        yield 'function_to_constant where the constant is imported from elsewhere' => ['function_to_constant', 'namespace N; use const Foo\PHP_VERSION; $x = phpversion();'];
        yield 'function_to_constant where a group imports the constant from elsewhere' => ['function_to_constant', 'namespace N; use const Foo\\{BAR, PHP_VERSION}; $x = phpversion();'];
        yield 'function_to_constant where a mixed group imports the constant' => ['function_to_constant', 'namespace N; use Foo\\{Bar, const PHP_VERSION}; $x = phpversion();'];
        yield 'error_suppression assigned by reference' => ['error_suppression', '$x = &trigger_error(\'a\', E_USER_DEPRECATED);'];
    }

    #[DataProvider('lookAlikes')]
    public function testLeavesLookAlikes(string $rule, string $code): void
    {
        $batch = RuleBatch::of(__METHOD__, static function (): iterable {
            foreach (self::lookAlikes() as [$name, $lookAlike]) {
                yield [$name, "<?php\n".$lookAlike."\n"];
            }
        });

        self::assertSame(0, $batch->reported($rule, "<?php\n".$code."\n"));
    }

    /** @return iterable<string, array{list<string>, string, string}> rules, code and fixed code */
    public static function together(): iterable
    {
        yield 'dir_constant goes before combine_nested_dirname' => [['combine_nested_dirname', 'dir_constant'], '$x = dirname(dirname(__FILE__));', '$x = dirname(__DIR__);'];
        yield 'both fopen rules on one mode' => [['fopen_flag_order', 'fopen_flags'], '$x = fopen($f, \'tbr+\');', '$x = fopen($f, \'r+\');'];
        yield 'sprintf around is_null' => [['no_useless_sprintf', 'is_null'], '$x = \'a\'.sprintf(is_null($a));', '$x = \'a\'.(null === $a);'];
        yield 'is_null around sprintf' => [['no_useless_sprintf', 'is_null'], '$x = is_null(sprintf($a ?? \'b\'));', '$x = null === ($a ?? \'b\');'];
        yield 'intval around sprintf' => [['no_useless_sprintf', 'modernize_types_casting'], '$x = intval(sprintf($a.$b));', '$x = (int) ($a.$b);'];
        yield 'pow around sprintf' => [['no_useless_sprintf', 'pow_to_exponentiation'], '$x = pow(sprintf($a + $b), 2);', '$x = ($a + $b)** 2;'];
        yield 'pow around sprintf before a trailing comma' => [['no_useless_sprintf', 'pow_to_exponentiation'], '$x = pow(2, sprintf($a + $b),);', '$x = 2**( $a + $b);'];
        yield 'an alias of implode' => [['implode_call', 'no_alias_functions'], '$x = join($a, \',\');', '$x = implode(\',\', $a);'];
    }

    /** @param list<string> $rules */
    #[DataProvider('together')]
    public function testRulesSettleTogether(array $rules, string $code, string $fixed): void
    {
        $batch = RuleBatch::of(__METHOD__, static function (): iterable {
            foreach (self::together() as [$names, $before]) {
                yield [$names, "<?php\n".$before."\n"];
            }
        });

        self::assertSame("<?php\n".$fixed."\n", $batch->fixed($rules, "<?php\n".$code."\n", safety: ['--potentially-unsafe']));
    }
}
