<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/**
 * The rules that rewrite calls of global functions, each on the code it changes
 * and on look-alikes it has to leave. PHP-CS-Fixer's own cases run in the
 * compatibility harness.
 */
final class FunctionCallRulesTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> rule, code and fixed code */
    public static function fixes(): iterable
    {
        yield 'array_push' => ['array_push', 'array_push($a, $b);', '$a[] = $b;'];
        yield 'array_push in a namespace' => ['array_push', 'namespace N; if ($c) \array_push($a->b[0], [$d, 1]);', 'namespace N; if ($c) $a->b[0][] = [$d, 1];'];
        yield 'is_null' => ['is_null', '$x = is_null($a) || !\is_null($b);', '$x = null === $a || null !== $b;'];
        yield 'is_null next to a comparison' => ['is_null', '$x = false === is_null($a ?? $b);', '$x = false === (null === ($a ?? $b));'];
        yield 'is_null in is_null' => ['is_null', '$x = is_null(is_null($a));', '$x = null === (null === $a);'];
        yield 'is_null right after a keyword' => ['is_null', 'return!\is_null($a);', 'return null !== $a;'];
        yield 'modernize_strpos' => ['modernize_strpos', '$x = strpos($a, $b) === 0 || false === \strpos($a, $b);', '$x = str_starts_with($a, $b)   ||   !\str_contains($a, $b);'];
        yield 'modernize_types_casting' => ['modernize_types_casting', '$x = intval($a) + \boolval($b . $c) + strval(floatval($d));', '$x = (int) $a + (bool) ($b . $c) + (string) ((float) $d);'];
        yield 'modernize_types_casting before pow' => ['modernize_types_casting', '$x = pow(intval($a), 2);', '$x = pow(((int) $a), 2);'];
        yield 'native_function_casing' => ['native_function_casing', '$x = StrLen($a) + \STR_PAD($b, 2);', '$x = strlen($a) + \str_pad($b, 2);'];
        yield 'native_function_invocation' => ['native_function_invocation', 'namespace N; $x = count($a) + \json_encode($b) + StrLen($c);', 'namespace N; $x = \count($a) + json_encode($b) + \StrLen($c);'];
        yield 'native_function_invocation in the global namespace' => ['native_function_invocation', '$x = \count($a) + strlen($b);', '$x = count($a) + strlen($b);'];
        yield 'no_alias_functions' => ['no_alias_functions', 'namespace N; $x = join(",", $a) . \SizeOf($b);', 'namespace N; $x = implode(",", $a) . \count($b);'];
        yield 'pow_to_exponentiation' => ['pow_to_exponentiation', '$x = pow($a, 2) + \pow($b + 1, -2,);', '$x = $a** 2 + ($b + 1)**( -2);'];
        yield 'pow in pow' => ['pow_to_exponentiation', '$x = pow(pow($a, 2), 3);', '$x = ($a** 2)** 3;'];
        yield 'set_type_to_cast' => ['set_type_to_cast', 'settype($a, "integer"); settype($b, "null");', '$a = (int) $a; $b = null;'];
        yield 'string_length_to_empty' => ['string_length_to_empty', '$x = strlen($a) === 0 || 0 < \strlen($b . $c);', '$x = $a === \'\' || \'\' !== ($b . $c);'];
        yield 'modernize_strpos of named arguments' => ['modernize_strpos', '$x = strpos(haystack: $a, needle: $b) === 0;', '$x = str_starts_with(haystack: $a, needle: $b)  ;'];
        // Text inside an interpolated string is no punctuation.
        yield 'array_push of a string' => ['array_push', 'array_push($a, "$b,$c");', '$a[] = "$b,$c";'];
        yield 'modernize_strpos of brackets in a string' => ['modernize_strpos', '$x = strpos($a, "[$b]") !== false;', '$x = str_contains($a, "[$b]")  ;'];
        yield 'modernize_strpos of a comma in a string' => ['modernize_strpos', '$x = strpos($a, "$b,$c") === 0;', '$x = str_starts_with($a, "$b,$c")  ;'];
        yield 'modernize_types_casting of a string' => ['modernize_types_casting', '$x = intval("$a,$b");', '$x = (int) ("$a,$b");'];
        yield 'string_length_to_empty of a string' => ['string_length_to_empty', '$x = strlen("($a)") === 0;', '$x = ("($a)") === \'\';'];
    }

    #[DataProvider('fixes')]
    public function testFixesAsAPotentiallyUnsafeChange(string $rule, string $code, string $fixed): void
    {
        $mago = new MagoWorkspace();
        $rules = ['symfony/'.$rule];
        $code = "<?php\n".$code."\n";
        $fixed = "<?php\n".$fixed."\n";
        // PHP-CS-Fixer calls every one of these risky but `native_function_casing`.
        $plain = 'native_function_casing' === $rule ? $fixed : $code;

        self::assertSame($plain, $mago->fix(['Case' => $code], '8.1', $rules, safety: [])['Case']);
        self::assertSame($fixed, $mago->fix(['Case' => $code], '8.1', $rules, safety: ['--potentially-unsafe'])['Case']);
        self::assertSame(0, $mago->report(['Case' => $fixed], '8.1', $rules)['Case']);
    }

    /** @return iterable<string, array{string, string}> rule and code */
    public static function lookAlikes(): iterable
    {
        yield 'array_push whose result is used' => ['array_push', '$n = array_push($a, $b);'];
        yield 'array_push of several values' => ['array_push', 'array_push($a, $b, $c); array_push($a, ...$b); array_push($a[f()], $b, );'];
        yield 'is_null of a named argument' => ['is_null', '$x = is_null(value: $a);'];
        yield 'is_null of the namespace' => ['is_null', 'namespace N; is_null($a); function is_null($a) {}'];
        yield 'modernize_strpos in arithmetic' => ['modernize_strpos', '$x = strpos($a, $b) === 0 + 1; $y = strpos($a, $b) == 0;'];
        yield 'modernize_types_casting with a base' => ['modernize_types_casting', '$x = intval($a, 16) . intval(...$a) . intval(value: $b) . $c->intval($d);'];
        yield 'native_function_casing of another function' => ['native_function_casing', 'namespace N; use function Foo\StrLen; StrLen($a); My_Function(); $o->StrLen(); new StrLen();'];
        yield 'no_alias_functions of an import' => ['no_alias_functions', 'namespace N; use function Foo\join; join($a); Bar\join($a); join(...);'];
        yield 'pow of named or unpacked arguments' => ['pow_to_exponentiation', 'pow(...$a); pow(base: 2, exponent: 3); pow(2); pow(?, 2);'];
        yield 'set_type_to_cast used as a value' => ['set_type_to_cast', '$x = settype($a, "int"); settype($a, $type); settype($a, "resource"); \settype($a, "int");'];
        yield 'string_length_to_empty of two' => ['string_length_to_empty', '$x = strlen($a) === 2 || strlen($a) > 1 || 1 + strlen($a) === 0 || strlen(string: $a) === 0;'];
        yield 'array_push of a value and a string' => ['array_push', 'array_push($a, $b, "[$c]");'];
    }

    #[DataProvider('lookAlikes')]
    public function testLeavesLookAlikes(string $rule, string $code): void
    {
        self::assertSame(0, (new MagoWorkspace())->report(['Case' => "<?php\n".$code."\n"], '8.1', ['symfony/'.$rule])['Case']);
    }
}
