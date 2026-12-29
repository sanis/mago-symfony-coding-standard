<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Syntax;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Syntax\FunctionCall;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Tokens;

final class GlobalFunctionCallsTest extends TestCase
{
    /** @return iterable<string, array{list<string>, string}> */
    public static function files(): iterable
    {
        yield 'plain and fully qualified calls' => [['a', 'b'], '<?php a(); \B();'];
        yield 'qualified and relative names' => [[], '<?php Foo\a(); \Foo\b(); namespace\c();'];
        yield 'methods, static calls and new' => [[], '<?php $o->a(); $o?->b(); C::c(); new d(); new \e();'];
        yield 'declarations' => [[], '<?php function a() {} function &b() {} class C { function d() {} function &e() {} }'];
        yield 'first-class callables and partial applications' => [['d'], '<?php a(...); \b(...); c(?, 1); d(...$x); e(x: ?);'];
        yield 'attributes' => [['c'], '<?php #[A(1), B(2)] function f() { c(); } #[\D()] class E {}'];
        yield 'keywords are not calls' => [[], '<?php isset($a); empty($a); list($a) = []; exit(); array();'];
        yield 'declared in the namespace' => [['b'], '<?php namespace N; A(); b(); function a() {}'];
        yield 'declared in a nested block of the namespace' => [[], '<?php namespace N; a(); if (true) { function a() {} }'];
        yield 'a method is no declaration' => [['a'], '<?php namespace N; a(); class C { function a() {} } $x = new class { function a() {} };'];
        yield 'declared in the global namespace' => [['a'], '<?php a(); function a() {}'];
        yield 'declared in another namespace' => [['a'], '<?php namespace N { function a() {} } namespace M { a(); }'];
        yield 'imported from elsewhere' => [[], '<?php namespace N; use function Foo\a; use function Foo\{b, x as c}; use function d as e, Foo\f; a(); b(); c(); e(); f();'];
        yield 'imported global function' => [['a', 'b'], '<?php namespace N; use function a; use function \b; a(); b();'];
        yield 'a fully qualified call ignores imports' => [['a'], '<?php namespace N; use function Foo\a; \a();'];
        yield 'a class import is no function import' => [['a', 'b'], '<?php namespace N; use Foo\a; use const Foo\b; a(); b();'];
        yield 'imports end with their namespace' => [['a'], '<?php namespace N { use function Foo\a; a(); } namespace M { a(); }'];
        yield 'set hook' => [['set'], '<?php set($a, 1); class C { public $p { set($v) { } } public $q { get => 1; set($v) => $v; } }'];
    }

    /** @param list<string> $expected */
    #[DataProvider('files')]
    public function testFindsTheCallsThatReachTheGlobalFunction(array $expected, string $code): void
    {
        $calls = (new GlobalFunctionCalls(new Tokens($code)))->all();

        self::assertSame($expected, array_map(static fn (FunctionCall $call): string => $call->function, $calls));
    }

    public function testNamespaceLookupUsesTheCallSiteAcrossSeparateBlocks(): void
    {
        $calls = new GlobalFunctionCalls(new Tokens(<<<'PHP'
            <?php
            namespace Example { function count($items) {} }
            namespace Other { probe(); }
            namespace example { probe(); }
            PHP));
        [$other, $example] = $calls->named('probe');

        self::assertFalse($calls->declaresInNamespace($other->name, 'count'));
        self::assertTrue($calls->declaresInNamespace($example->name, 'count'));
        self::assertTrue($calls->declaresInNamespace($example->name, 'sizeof', 'count'));
    }

    public function testDescribesTheCall(): void
    {
        $tokens = new Tokens('<?php \STR_Pad($a, f(1, 2), [3, 4],);');
        $call = (new GlobalFunctionCalls($tokens))->named('str_pad')[0];

        self::assertSame('str_pad', $call->function);
        self::assertTrue($call->qualified);
        self::assertSame('\STR_Pad', $tokens->all[$call->name]->text);
        self::assertSame('(', $tokens->all[$call->open]->text);
        self::assertSame(')', $tokens->all[$call->close]->text);
        self::assertSame(['$a', ' f(1, 2)', ' [3, 4]'], array_map(static fn (array $argument): string => self::text($tokens, $argument), $call->arguments));
        self::assertSame(',', $tokens->all[(int) $call->trailingComma]->text);
        self::assertTrue($call->hasOnlyPlainArguments());
    }

    public function testKnowsNamedAndUnpackedArguments(): void
    {
        $calls = new GlobalFunctionCalls(new Tokens('<?php a(x: 1); b(...$x); c(D::E, $f ? G : H); d();'));

        self::assertSame(
            [false, false, true, true],
            array_map(static fn (FunctionCall $call): bool => $call->hasOnlyPlainArguments(), $calls->all()),
        );
        self::assertSame([], $calls->named('d')[0]->arguments);
    }

    public function testReadsNoPunctuationInsideStrings(): void
    {
        $tokens = new Tokens("<?php a(\"\$b,\$c\", \"(\$d)\", \"[\$e\", <<<X\n\$f, {\$g}]\nX);");
        $call = (new GlobalFunctionCalls($tokens))->all()[0];

        self::assertSame(
            ['"$b,$c"', ' "($d)"', ' "[$e"', " <<<X\n\$f, {\$g}]\nX"],
            array_map(static fn (array $argument): string => self::text($tokens, $argument), $call->arguments),
        );
    }

    /** @param array{int, int} $range */
    private static function text(Tokens $tokens, array $range): string
    {
        return implode('', array_column(array_slice($tokens->all, $range[0], $range[1] - $range[0] + 1), 'text'));
    }
}
