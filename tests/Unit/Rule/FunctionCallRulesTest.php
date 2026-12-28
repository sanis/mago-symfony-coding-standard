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
        // `global_namespace_import` does not apply to a file with two namespaces.
        yield 'native_function_invocation of an imported function' => ['native_function_invocation', 'namespace A { use function trim; \trim($a); } namespace B {}', 'namespace A { use function trim; trim($a); } namespace B {}'];
        yield 'no_alias_functions' => ['no_alias_functions', 'namespace N; $x = join(",", $a) . \SizeOf($b);', 'namespace N; $x = implode(",", $a) . \count($b);'];
        yield 'pow_to_exponentiation' => ['pow_to_exponentiation', '$x = pow($a, 2) + \pow($b + 1, -2,);', '$x = $a** 2 + ($b + 1)**( -2);'];
        yield 'pow in pow' => ['pow_to_exponentiation', '$x = pow(pow($a, 2), 3);', '$x = ($a** 2)** 3;'];
        yield 'pow of a first-class callable' => ['pow_to_exponentiation', '$x = pow(array_sum(array_map(abs(...), $v)), 2) + pow(f(...)(1), 2);', '$x = array_sum(array_map(abs(...), $v))** 2 + f(...)(1)** 2;'];
        yield 'set_type_to_cast' => ['set_type_to_cast', 'settype($a, "integer"); settype($b, "null");', '$a = (int) $a; $b = null;'];
        yield 'string_length_to_empty' => ['string_length_to_empty', '$x = strlen($a) === 0 || 0 < \strlen($b . $c);', '$x = $a === \'\' || \'\' !== ($b . $c);'];
        yield 'modernize_strpos of named arguments' => ['modernize_strpos', '$x = strpos(haystack: $a, needle: $b) === 0;', '$x = str_starts_with(haystack: $a, needle: $b)  ;'];
        yield 'array_push in the body of a for' => ['array_push', 'for ($i = 0; $i < 2; ++$i) array_push($b, $i);', 'for ($i = 0; $i < 2; ++$i) $b[] = $i;'];
        yield 'set_type_to_cast after a for header' => ['set_type_to_cast', 'for (;;) { settype($a, "int"); }', 'for (;;) { $a = (int) $a; }'];
        // Text inside an interpolated string is no punctuation.
        yield 'array_push of a string' => ['array_push', 'array_push($a, "$b,$c");', '$a[] = "$b,$c";'];
        yield 'modernize_strpos of brackets in a string' => ['modernize_strpos', '$x = strpos($a, "[$b]") !== false;', '$x = str_contains($a, "[$b]")  ;'];
        yield 'modernize_strpos of a comma in a string' => ['modernize_strpos', '$x = strpos($a, "$b,$c") === 0;', '$x = str_starts_with($a, "$b,$c")  ;'];
        yield 'modernize_types_casting of a string' => ['modernize_types_casting', '$x = intval("$a,$b");', '$x = (int) ("$a,$b");'];
        yield 'string_length_to_empty of a string' => ['string_length_to_empty', '$x = strlen("($a)") === 0;', '$x = ("($a)") === \'\';'];
        yield 'pow before a concatenation' => ['pow_to_exponentiation', '$x = pow($a, 2).\'px\';', '$x = $a** 2 .\'px\';'];
        yield 'pow after a concatenation' => ['pow_to_exponentiation', '$x = \'a\'.pow(2, $n);', '$x = \'a\'. 2** $n;'];
        yield 'pow joined to pow' => ['pow_to_exponentiation', '$x = pow(1, 2).pow(3, 4);', '$x = 1** 2 . 3** 4;'];
        yield 'pow of a decrement after a minus' => ['pow_to_exponentiation', '$x = $b-pow(--$a, 2);', '$x = $b- --$a** 2;'];
        yield 'pow of a comment after a division' => ['pow_to_exponentiation', '$x = $b/pow(/* a */$a, 2);', '$x = $b/ /* a */$a** 2;'];
        yield 'pow of names ending in digits' => ['pow_to_exponentiation', '$x = pow($a1, $b2).\'x\';', '$x = $a1** $b2.\'x\';'];
        yield 'intval before a concatenation' => ['modernize_types_casting', '$x = intval(5).\'x\';', '$x = (int) 5 .\'x\';'];
        yield 'pow before pow' => ['pow_to_exponentiation', '$x = pow($a, 2) ** 3;', '$x = ($a** 2) ** 3;'];
        yield 'is_null in arithmetic' => ['is_null', '$x = is_null($a) * 5 - 1 + is_null($b);', '$x = (null === $a) * 5 - 1 + (null === $b);'];
        yield 'is_null compared to is_null' => ['is_null', '$x = is_null($a) <=> is_null($b);', '$x = (null === $a) <=> (null === $b);'];
        yield 'is_null negated twice' => ['is_null', '$x = !!is_null($a);', '$x = !(null !== $a);'];
        yield 'is_null negated before a tighter operator' => ['is_null', '$x = !is_null($a) ** 2; $y = !is_null($b) instanceof \stdClass; $z = !is_null($c)[0]; $w = !is_null($d) * 5;', '$x = !(null === $a) ** 2; $y = !(null === $b) instanceof \stdClass; $z = !(null === $c)[0]; $w = (null !== $d) * 5;'];
        yield 'is_null after a concatenation' => ['is_null', '$x = \'a\'.is_null($a);', '$x = \'a\'.(null === $a);'];
        yield 'is_null before a member or a call' => ['is_null', '$x = is_null($a)->p; $y = !is_null($b)::X; $z = !is_null($c)?->p; $w = !is_null($d)();', '$x = (null === $a)->p; $y = !(null === $b)::X; $z = !(null === $c)?->p; $w = !(null === $d)();'];
        yield 'modernize_types_casting before a member or a call' => ['modernize_types_casting', '$x = strval(new C())::v(); $y = strval($a)(); $z = intval($b)->p;', '$x = ((string) (new C()))::v(); $y = ((string) $a)(); $z = ((int) $b)->p;'];
        yield 'pow before a member or a call' => ['pow_to_exponentiation', '$x = pow($a, 2)->p; $y = pow($a, 2)::make(); $z = pow($a, 2)();', '$x = ($a** 2)->p; $y = ($a** 2)::make(); $z = ($a** 2)();'];
        yield 'no_alias_functions of a qualified call under an import' => ['no_alias_functions', 'namespace N; use function Foo\count; $x = \sizeof($a);', 'namespace N; use function Foo\count; $x = \count($a);'];
        yield 'modernize_strpos of a qualified call in its own namespace' => ['modernize_strpos', 'namespace N; function str_contains($a, $b) { return \strpos($a, $b) !== false; }', 'namespace N; function str_contains($a, $b) { return \str_contains($a, $b)  ; }'];
        yield 'is_null of a coalescing assignment' => ['is_null', '$x = is_null($a ??= f()) || $b;', '$x = null === ($a ??= f()) || $b;'];
        yield 'is_null of an assignment in a condition' => ['is_null', '$x = is_null($this->u ??= $this->load()) ? 1 : 2;', '$x = null === ($this->u ??= $this->load()) ? 1 : 2;'];
        yield 'is_null of yield' => ['is_null', 'function f($a, $b) { return is_null(yield $a) || $b; }', 'function f($a, $b) { return null === (yield $a) || $b; }'];
        yield 'is_null of looser operators' => ['is_null', '$x = is_null($a && $b) || is_null($c == $d) || is_null(include $f) || is_null($g and $h);', '$x = null === ($a && $b) || null === ($c == $d) || null === (include $f) || null === ($g and $h);'];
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
        // PHP-CS-Fixer calls every one of these risky but `native_function_casing`.
        $plain = 'native_function_casing' === $rule ? $fixed : $code;

        self::assertSame($plain, $batch->fixed($rule, $code, safety: []));
        self::assertSame($fixed, $batch->fixed($rule, $code, safety: ['--potentially-unsafe']));
        self::assertSame(0, $batch->reported($rule, $fixed));
    }

    /** @return iterable<string, array{string, string}> rule and code */
    public static function lookAlikes(): iterable
    {
        yield 'array_push whose result is used' => ['array_push', '$n = array_push($a, $b);'];
        yield 'array_push of several values' => ['array_push', 'array_push($a, $b, $c); array_push($a, ...$b); array_push($a[f()], $b, );'];
        yield 'array_push as a for condition' => ['array_push', 'for ($i = 0; array_push($a, $i); ) {}'];
        yield 'set_type_to_cast as a for condition' => ['set_type_to_cast', 'for (; settype($a, "int"); ) {} for ($i = f(1); settype($b, "int"); ++$i): endfor;'];
        yield 'is_null of an argument by another name' => ['is_null', '$x = is_null(other: $a);'];
        yield 'is_null of an unpacked argument' => ['is_null', '$x = is_null(...$a);'];
        yield 'is_null of the namespace' => ['is_null', 'namespace N; is_null($a); function is_null($a) {}'];
        yield 'modernize_strpos in arithmetic' => ['modernize_strpos', '$x = strpos($a, $b) === 0 + 1; $y = strpos($a, $b) == 0;'];
        yield 'modernize_types_casting with a base' => ['modernize_types_casting', '$x = intval($a, 16) . intval(...$a) . intval(value: $b) . $c->intval($d);'];
        yield 'native_function_casing of another function' => ['native_function_casing', 'namespace N; use function Foo\StrLen; StrLen($a); My_Function(); $o->StrLen(); new StrLen();'];
        yield 'no_alias_functions of an import' => ['no_alias_functions', 'namespace N; use function Foo\join; join($a); Bar\join($a); join(...);'];
        yield 'pow of named or unpacked arguments' => ['pow_to_exponentiation', 'pow(...$a); pow(base: 2, exponent: 3); pow(2); pow(?, 2); pow(max(...$v), 2); pow(count([...$a, ...$b]), 2);'];
        yield 'set_type_to_cast used as a value' => ['set_type_to_cast', '$x = settype($a, "int"); settype($a, $type); settype($a, "resource"); \settype($a, "int");'];
        yield 'string_length_to_empty of two' => ['string_length_to_empty', '$x = strlen($a) === 2 || strlen($a) > 1 || 1 + strlen($a) === 0 || strlen(string: $a) === 0;'];
        yield 'array_push of a value and a string' => ['array_push', 'array_push($a, $b, "[$c]");'];
        yield 'set_type_to_cast before a logical operator' => ['set_type_to_cast', 'settype($a, "int") or die(); settype($b, "int") and f(); settype($c, "int") xor f(); settype($d, "int") || die();'];
        yield 'native_function_invocation of the function being declared' => ['native_function_invocation', 'namespace N; function json_encode($v) { return \json_encode($v, 4); }'];
        yield 'native_function_invocation under an import' => ['native_function_invocation', 'namespace N; use function Safe\json_encode; $x = \json_encode($v);'];
        yield 'native_function_invocation where the backslash would be written again' => ['native_function_invocation', 'namespace N; use function trim; $x = \trim($a);'];
        yield 'modernize_strpos in its own replacement' => ['modernize_strpos', 'namespace N; function str_contains($a, $b) { return strpos($a, $b) !== false; }'];
        yield 'no_alias_functions under an import of the new name' => ['no_alias_functions', 'namespace N; use function Foo\count; $x = sizeof($a);'];
        yield 'string_length_to_empty next to a comparison' => ['string_length_to_empty', '$x = strlen($a) > 0 === $b; $y = strlen($a) > 0 == strlen($b) > 0; $z = $b != strlen($a) > 0; $w = 0 < strlen($a) === $b;'];
        yield 'string_length_to_empty after a cast' => ['string_length_to_empty', '$x = (int) strlen($a) > 0;'];
        yield 'modernize_strpos taken by the operator before' => ['modernize_strpos', '$x = (int) strpos($a, $b) === 0; $y = (bool) strpos($a, $b) === false; $z = !strpos($a, $b) === false; $w = $n - strpos($a, $b) === 0;'];
        yield 'modernize_strpos taken by the operator after' => ['modernize_strpos', '$x = 0 === strpos($a, $b) - 1;'];
        yield 'no_alias_functions of a global function the file declares' => ['no_alias_functions', 'function close($c) {} function is_real($v) {} close($a); \is_real($b);'];
        yield 'no_alias_functions to a global function the file declares' => ['no_alias_functions', 'if (!function_exists("implode")) { function implode($a, $b) {} } join(",", $a);'];
        yield 'modernize_strpos in a global polyfill' => ['modernize_strpos', 'if (!function_exists("str_contains")) { function str_contains($h, $n) { return "" === $n || false !== strpos($h, $n) || false !== \strpos($h, $n); } }'];
        yield 'modernize_strpos of a member named false' => ['modernize_strpos', '$x = Flag::FALSE !== strpos($a, $b); $y = Flag::FALSE === strpos($a, $b); $z = $o->false === strpos($a, $b); $w = $o?->false !== strpos($a, $b);'];
        yield 'modernize_strpos before a member' => ['modernize_strpos', '$x = 0 === strpos($a, $b)->p; $y = false !== strpos($a, $b)::X;'];
        yield 'string_length_to_empty before a member' => ['string_length_to_empty', '$x = 0 === strlen($a)->p; $y = 0 < strlen($a)::X;'];
        yield 'modernize_strpos of unpacked arguments' => ['modernize_strpos', '$x = strpos($a, ...$b) === 0; $y = false !== \strpos(...$a, ...$b);'];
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

    public function testANamedIsNullArgumentThatStartsAComparisonKeepsItsParentheses(): void
    {
        $fixed = (new MagoWorkspace())->fix(['Case' => '<?php $x = is_null(value: strlen($a) === 0);'], '8.3', ['symfony/is_null', 'symfony/string_length_to_empty']);

        self::assertSame('<?php $x = null === ($a === \'\');', $fixed['Case']);
    }
}
