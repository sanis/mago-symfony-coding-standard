<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/**
 * The rules that replace a call or its name, which must leave a call behind `&`: only one can
 * stand there, and PHP refuses some built-in ones once their name resolves when
 * the file is compiled. Also `no_useless_sprintf`, which would hand out a
 * variable where a function or property hook returns by reference.
 */
final class ReferencedCallsTest extends TestCase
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
        }

        yield 'string_length_to_empty' => ['string_length_to_empty', '$x = &\strlen($a) > 0;'];
        yield 'modernize_strpos' => ['modernize_strpos', '$x = &strpos($a, $b) !== 0;'];

        yield 'native_function_invocation' => ['native_function_invocation', 'namespace N; $x = &intval($a); $y = &count($a);'];
        yield 'no_alias_functions' => ['no_alias_functions', '$x = &join(\',\', $a); $y = &chop($a); $z = &is_integer($a);'];
        yield 'ereg_to_preg' => ['ereg_to_preg', '$x = &ereg(\'a\', $b);'];

        $byReference = [
            'a function' => 'function &f($a) { return sprintf($a); }',
            'a method' => 'class A { public function &f($a) { if ($a) { return (sprintf($a)); } } }',
            'a closure' => '$f = function &($a) use ($b): string { return sprintf($a); };',
            'an arrow function' => '$f = fn &(string $a): string => sprintf($a);',
            'a property hook with a block' => 'class A { private $n; public $p { &get { return sprintf($this->n); } } }',
            'a property hook with an arrow' => 'class A { private $n; public $p { &get => sprintf($this->n); } }',
            'a generator' => 'function &f($a) { yield sprintf($a); }',
            'a generator with keys' => 'function &f($a) { yield 1 => sprintf($a); }',
        ];
        foreach ($byReference as $where => $code) {
            yield "no_useless_sprintf in $where returning by reference" => ['no_useless_sprintf', $code];
        }
    }

    #[DataProvider('leftAlone')]
    public function testLeavesThemAlone(string $rule, string $code): void
    {
        $mago = new MagoWorkspace();

        self::assertSame(0, $mago->report(['Case' => "<?php\n".$code."\n"], '8.4', ['symfony/'.$rule])['Case']);
    }

    /** @return iterable<string, array{string, string}> code and what the preset makes of it */
    public static function preset(): iterable
    {
        yield 'in a namespace' => [
            "namespace N;\n\nfunction f(\$a)\n{\n    \$x = &intval(\$a);\n    \$y = &is_null(\$a);\n    \$z = &count(\$a);\n    \$d = &dirname(dirname(\$a));\n    \$i = &implode(\$a);\n    \$o = &fopen(\$a, 'rb');\n\n    return [intval(\$a), is_null(\$a), count(\$a)];\n}\n",
            "namespace N;\n\nfunction f(\$a)\n{\n    \$x = &intval(\$a);\n    \$y = &is_null(\$a);\n    \$z = &count(\$a);\n    \$d = &dirname(\$a, 2);\n    \$i = &implode('', \$a);\n    \$o = &fopen(\$a, 'r');\n\n    return [(int) \$a, null === \$a, \\count(\$a)];\n}\n",
        ];
        yield 'outside a namespace' => [
            "function f(\$a)\n{\n    \$x = &join(',', \$a);\n    \$y = &chop(\$a);\n    \$z = &is_integer(\$a);\n    \$e = &ereg('a', \$a);\n\n    return [join(',', \$a), chop(\$a), is_integer(\$a)];\n}\n",
            "function f(\$a)\n{\n    \$x = &join(',', \$a);\n    \$y = &chop(\$a);\n    \$z = &is_integer(\$a);\n    \$e = &ereg('a', \$a);\n\n    return [implode(',', \$a), rtrim(\$a), is_int(\$a)];\n}\n",
        ];
    }

    #[DataProvider('preset')]
    public function testThePresetLeavesCodeThatCompiles(string $code, string $fixed): void
    {
        $result = (new MagoWorkspace())->recipe(['Case' => "<?php\n\n".$code], '8.4')['Case'];

        self::assertSame("<?php\n\n".$fixed, $result);

        $lint = proc_open([PHP_BINARY, '-l'], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
        self::assertIsResource($lint);
        fwrite($pipes[0], $result);
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);

        self::assertSame(0, proc_close($lint), $output);
    }

    /** @return iterable<string, array{string, string, string}> rule, code and fixed code */
    public static function fixed(): iterable
    {
        yield 'a bitwise and' => ['modernize_types_casting', '$x = $a & intval($b);', '$x = $a & (int) $b;'];
        yield 'a cast returned by reference' => ['modernize_types_casting', 'function &f($x) { return intval($x); }', 'function &f($x) { return (int) $x; }'];
        yield 'after a function returning by reference' => ['no_useless_sprintf', 'function &f() {} function g($a) { return sprintf($a); }', 'function &f() {} function g($a) { return $a; }'];
        yield 'after an arrow function returning by reference' => ['no_useless_sprintf', '$x = [fn &() => $b, sprintf($a)];', '$x = [fn &() => $b, $a];'];
        yield 'a property hook returning by value' => ['no_useless_sprintf', 'class A { private $n; public $p { get => sprintf($this->n); } }', 'class A { private $n; public $p { get => $this->n; } }'];
        yield 'a power inside one that stays' => ['pow_to_exponentiation', '$x = &pow(pow($a, 2), 3);', '$x = &pow($a** 2, 3);'];
        yield 'a cast that is the base of a power that stays' => ['modernize_types_casting', '$x = &pow(intval($a), 2);', '$x = &pow((int) $a, 2);'];
    }

    #[DataProvider('fixed')]
    public function testFixesWhatOnlyLooksAlike(string $rule, string $code, string $fixed): void
    {
        $mago = new MagoWorkspace();

        self::assertSame(
            "<?php\n".$fixed."\n",
            $mago->fix(['Case' => "<?php\n".$code."\n"], '8.4', ['symfony/'.$rule], safety: ['--potentially-unsafe'])['Case'],
        );
    }
}
