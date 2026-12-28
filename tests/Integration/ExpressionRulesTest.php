<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/** The operator, closure and expression rules, all at once. */
#[RequiresPhp('>= 8.5.0')]
final class ExpressionRulesTest extends TestCase
{
    private const FIXERS = [
        'lambda_not_used_import',
        'logical_operators',
        'long_to_shorthand_operator',
        'standardize_increment',
        'native_constant_invocation',
        'no_alias_language_construct_call',
        'no_homoglyph_names',
        'no_unreachable_default_argument_value',
        'no_useless_concat_operator',
        'no_useless_nullsafe_operator',
        'semicolon_after_instruction',
        'standardize_not_equals',
        'static_lambda',
        'ternary_to_elvis_operator',
    ];

    public function testTheirFixesAddUp(): void
    {
        $source = <<<'PHP'
            <?php

            $i = $i + 1;
            $f = function ($a = 1, $b) use ($unused) {
                return $b <> PHP_EOL and die('a'.'b'.'c');
            };
            $g = $this?->x ? $this?->x : 1;
            $h = static function () {};
            $i = #[A] static fn () => 1;

            PHP;
        $expected = <<<'PHP'
            <?php

            ++$i;
            $f = static function ($a, $b) {
                return $b != \PHP_EOL && exit('abc');
            };
            $g = $this->x ?  : 1;
            $h = static function () {};
            $i = #[A] static fn () => 1;

            PHP;

        self::assertSame($expected, $this->fix($source));
    }

    public function testTheyFixWhatStandsNextToWhatTheyLeave(): void
    {
        $source = <<<'PHP'
            <?php

            function f($a = [...X], $b) {}
            if ($c and $d = g()) {}
            $e or $e = [];

            PHP;
        $expected = <<<'PHP'
            <?php

            function f($a, $b) {}
            if ($c && $d = g()) {}
            $e || $e = [];

            PHP;

        self::assertSame($expected, $this->fix($source));
    }

    /** The expected code is what PHP-CS-Fixer 3.95.33 writes. */
    public function testTheyMatchPhpCsFixerAroundCommentsStaticAccessAndParentheses(): void
    {
        $source = <<<'PHP'
            <?php

            $a = "x " . "$b" * "$c";
            $f = "$g"[0] . "";
            $h = "Hello " . "$name";
            $i = "" . "$j";
            $k = "a" . "$b" . "c";

            $this->counter
                += 1;
            $l +=
                1;

            function g(A $a = /* c */ null, $b) {}
            function h(A|/* x */null $a = null, $b) {}

            self::$n = self::$n + 1;
            static::$n = static::$n . 'x';
            A::$n[0] = A::$n[0] + 1;
            $m = A::X * $m;
            $m = A::f() * $m;
            $m = $b::$c * $m;
            $m = $b?->c * $m;
            $m = [1] * $m;
            $m = $b * ($m);
            \A::$n = \A::$n + 2;
            Foo\A::$n = Foo\A::$n + 2;
            $this->a::$n = $this->a::$n . 'x';
            A::$b::$c = A::$b::$c + 2;

            PHP;
        $expected = <<<'PHP'
            <?php

            $a = "x " . "$b" * "$c";
            $f = "$g"[0] . "";
            $h = "Hello " . "$name";
            $i = "" . "$j";
            $k = "a" . "$b" . "c";

            ++$this->counter;
            ++$l;

            function g(A $a = /* c */ null, $b) {}
            function h(A|/* x */null $a, $b) {}

            self::$n = self::$n + 1;
            static::$n = static::$n . 'x';
            A::$n[0] = A::$n[0] + 1;
            $m = A::X * $m;
            $m = A::f() * $m;
            $m = $b::$c * $m;
            $m = $b?->c * $m;
            $m = [1] * $m;
            $m = $b * ($m);
            \A::$n += 2;
            Foo\A::$n += 2;
            $this->a::$n .= 'x';
            A::$b::$c = A::$b::$c + 2;

            PHP;

        self::assertSame($expected, $this->fix($source));
    }

    public function testOnlyClosuresThatMayNeedTheObjectStayNonStatic(): void
    {
        $source = <<<'PHP'
            <?php

            class B
            {
                public function create()
                {
                    return [
                        array_map(fn ($x) => Item::create($x), $xs),
                        foo(function () { return 1; })->call($bar),
                        fn () => B::create(),
                        fn () => static::create(),
                        \Closure::bind(closure: function () { return 1; }, newThis: $this),
                        \Closure::bind(newThis: $this, closure: (function () { return 2; })),
                        ((function () { return 3; }))->bindTo($this),
                        \Closure::bind((function () { return 4; }), $this),
                        App::bind(concrete: function () { return 5; }),
                        App::bind(function () { return 6; }, $this),
                    ];
                }
            }

            PHP;
        $expected = str_replace(
            ['fn ($x)', 'foo(function', 'concrete: function', 'App::bind(function'],
            ['static fn ($x)', 'foo(static function', 'concrete: static function', 'App::bind(static function'],
            $source,
        );

        self::assertSame($expected, $this->fix($source));
    }

    /** The expected code is what PHP-CS-Fixer 3.95.33 writes. */
    public function testTheyReadAnOperandAndALabelAsPhpCsFixerDoes(): void
    {
        $source = <<<'PHP'
            <?php

            foo(); self::$n = 2 * self::$n;
            if ($a) { self::$n = 2 * self::$n; }
            foo(self::$n = 2 * self::$n);

            switch ($x) {
                case Foo::BAR: $a = $a . 'x';
                case -1: $a = $a . 'x';
                case foo(): $a = $a . 'x';
                case \X: $a = $a . 'x';
                case 1: $a = $a . 'y';
                case X: $a = $a . 'y';
                default: $a = $a . 'y';
            }

            label: $a = $a . 'x';
            if ($x): $a = $a . 'y'; else: $a = $a . 'y'; endif;
            foo(b: $a = $a . 'x');
            foo(default: $a = $a . 'x');
            foo(else: $a = $a . 'x');
            if ($x) $a = $a . 'y';

            $m = (new Foo())->x() * $m;
            $m = (new Foo()) * $m;
            $m = [1, 2][0] * $m;
            $m = $n[0]->x() * $m;
            $m = namespace\X * $m;
            $m = foo(new Foo()) * $m;

            $s = "\0" . "Foo";
            $s = "\x4" . "g";
            $s = "\4" . "8";
            $s = "\u" . "a";

            PHP;
        $expected = <<<'PHP'
            <?php

            foo(); self::$n = 2 * self::$n;
            if ($a) { self::$n *= 2  ; }
            foo(self::$n *= 2  );

            switch ($x) {
                case Foo::BAR: $a = $a . 'x';
                case -1: $a = $a . 'x';
                case foo(): $a = $a . 'x';
                case \X: $a = $a . 'x';
                case 1: $a .= 'y';
                case X: $a .= 'y';
                default: $a .= 'y';
            }

            label: $a = $a . 'x';
            if ($x): $a .= 'y'; else: $a .= 'y'; endif;
            foo(b: $a = $a . 'x');
            foo(default: $a = $a . 'x');
            foo(else: $a = $a . 'x');
            if ($x) $a .= 'y';

            $m = (new Foo())->x() * $m;
            $m = (new Foo()) * $m;
            $m = [1, 2][0] * $m;
            $m *= $n[0]->x()  ;
            $m = namespace\X * $m;
            $m *= foo(new Foo())  ;

            $s = "\0Foo";
            $s = "\x4g";
            $s = "\48";
            $s = "\ua";

            PHP;

        self::assertSame($expected, $this->fix($source));
    }

    /** The expected code is what PHP-CS-Fixer 3.95.33 writes. */
    public function testTheyTellTokensApartAsPhpCsFixerDoes(): void
    {
        $source = <<<'PHP'
            <?php

            new Foo([$b->c() ? $b->c() : null]);
            $x->{$b ? $b : 1};
            $x?->{$b ? $b : 1};
            ${$b ? $b : 'a'} = 1;
            $y = $x::{$b ? $b : 'a'};
            $x::{$b ? $b : 'a'}();
            $a[$b ? $b : 1];
            if ($a) { $b ? $b : 1; }

            $z = [$i += 1];
            $z = ["x" => $i -= 1];
            $x::{$i += 1}();
            $a[$i += 1];
            $x->{$i += 1};

            $f = fn () => foo(parent: 1);
            $f = fn () => foo(1, parent: 1);
            $f = fn () => $c ? parent : 3;

            $s = 'a'.'ą';
            $s = 'Hej '.'Åsa';
            $s = 'на '.'хлеб';
            $s = 'a' /* ą */ . 'b';

            $g = function () use ($a) { class Z { function f($a) {} } };
            $g = function () use ($a) { interface I { function f($a); } };
            $g = function () use ($a) { trait T { function f() { return $a; } } };
            $g = function () use ($a) { return new class($a) {}; };

            PHP;
        $expected = <<<'PHP'
            <?php

            new Foo([$b->c() ? $b->c() : null]);
            $x->{$b ? $b : 1};
            $x?->{$b ? $b : 1};
            ${$b ? $b : 'a'} = 1;
            $y = $x::{$b ? $b : 'a'};
            $x::{$b ?  : 'a'}();
            $a[$b ?  : 1];
            if ($a) { $b ?  : 1; }

            $z = [$i += 1];
            $z = ["x" => $i -= 1];
            $x::{$i += 1}();
            $a[++$i];
            $x->{++$i};

            $f = static fn () => foo(parent: 1);
            $f = static fn () => foo(1, parent: 1);
            $f = fn () => $c ? parent : 3;

            $s = 'aą';
            $s = 'Hej Åsa';
            $s = 'на хлеб';
            $s = 'ab' /* ą */;

            $g = static function () { class Z { function f($a) {} } };
            $g = static function () { interface I { function f($a); } };
            $g = static function () { trait T { function f() { return $a; } } };
            $g = static function () use ($a) { return new class($a) {}; };

            PHP;

        self::assertSame($expected, $this->fix($source));
    }

    /** The expected code is what PHP-CS-Fixer 3.95.33 writes. */
    public function testTheyKnowTheBracesAndNamesThatPhpCsFixerSetsApart(): void
    {
        $source = <<<'PHP'
            <?php

            $row->{$p = $p . '_id'};
            $x->{$a = 2 * $a} = 1;
            $x?->{$a = $a . 'x'};
            ${$a = $a . 'x'} = 1;
            $y = Foo::{$a = $a . 'x'};
            Foo::{$a = $a . 'x'}();
            Foo::{$a = $a . 'x'} . 'y';
            if ($b) { $a = $a . 'x'; }

            $x = (new Foo ? new Foo : 1);
            foo(new Foo ? new Foo : 1);
            if (new Foo ? new Foo : 1) {}

            $f = fn () => new App\Parent\Child();
            $f = fn () => \Parent\Child::x();
            $f = fn () => Foo\Parent::class;
            $f = fn () => new App\Parents\Child();

            PHP;
        $expected = <<<'PHP'
            <?php

            $row->{$p = $p . '_id'};
            $x->{$a = 2 * $a} = 1;
            $x?->{$a = $a . 'x'};
            ${$a = $a . 'x'} = 1;
            $y = Foo::{$a = $a . 'x'};
            Foo::{$a .= 'x'}();
            Foo::{$a .= 'x'} . 'y';
            if ($b) { $a .= 'x'; }

            $x = (new Foo ? new Foo : 1);
            foo(new Foo ?   : 1);
            if (new Foo ?   : 1) {}

            $f = fn () => new App\Parent\Child();
            $f = fn () => \Parent\Child::x();
            $f = fn () => Foo\Parent::class;
            $f = static fn () => new App\Parents\Child();

            PHP;

        self::assertSame($expected, $this->fix($source));
    }

    /** The expected code is what PHP-CS-Fixer 3.95.33 writes. */
    public function testTheyEndAnInstructionWithABraceOfADynamicNameOrAGroupImport(): void
    {
        $source = <<<'PHP'
            <?= $row->{'x'} ?>
            <?php echo $this->{$name} ?>
            <?= $x?->{'a-b'} ?>
            <?= ${'a'} ?>
            <?= Foo::{'A'} ?>
            <?php use A\{B, C} ?>
            <?php if ($a) { ?>x<?php } ?>

            PHP;
        $expected = <<<'PHP'
            <?= $row->{'x'}; ?>
            <?php echo $this->{$name}; ?>
            <?= $x?->{'a-b'}; ?>
            <?= ${'a'}; ?>
            <?= Foo::{'A'}; ?>
            <?php use A\{B, C}; ?>
            <?php if ($a) { ?>x<?php } ?>

            PHP;

        self::assertSame($expected, $this->fix($source));
    }

    public function testAHomoglyphParameterIsRenamedWithTheArgumentThatNamesIt(): void
    {
        $source = <<<'PHP'
            <?php

            function f($nаme) {}
            f(nаme: 1);

            PHP;
        $expected = <<<'PHP'
            <?php

            function f($name) {}
            f(name: 1);

            PHP;

        self::assertSame($expected, $this->fix($source));
    }

    public function testAClassWrittenInsideAnotherHasMethodsOfItsOwn(): void
    {
        $source = <<<'PHP'
            <?php

            class C
            {
                public static function create() {}

                public function make()
                {
                    $inner = new class {
                        public function create() {}
                    };

                    return fn () => self::create();
                }
            }

            class D
            {
                public function create() {}

                public function make()
                {
                    return [
                        function () {
                            return new class {
                                public function make()
                                {
                                    return self::create();
                                }
                            };
                        },
                        function () {
                            return new class(self::create()) {};
                        },
                    ];
                }
            }

            PHP;
        $expected = str_replace(
            ['return fn ()', "return [\n            function () {"],
            ['return static fn ()', "return [\n            static function () {"],
            $source,
        );
        self::assertSame(2, substr_count($expected, 'static f') - substr_count($source, 'static f'));

        self::assertSame($expected, $this->fix($source));
    }

    public function testAHomoglyphThatWouldMergeTwoNamesIsReportedWithoutAFix(): void
    {
        $source = <<<'PHP'
            <?php

            function f($name) {
                return $nаme;
            }

            PHP;

        self::assertSame($source, $this->fix($source));
        self::assertSame(
            [4],
            (new MagoWorkspace())->lines(['Case' => $source], '8.5', ['symfony/no_homoglyph_names'])['Case'],
        );
    }

    /** Code where PHP-CS-Fixer changes what runs, and no test of it asks for that. */
    public function testCodeThatWouldBehaveDifferentlyStays(): void
    {
        $source = <<<'PHP'
            <?php

            $a = fopen('x', 'r') or die();
            $b = $c ? $d : $e or $f;
            $g or $h ?? $i;
            $j || $k and $l;
            $m[$n++] = $m[$n++] + 1;
            $o[key($o)] = $o[key($o)] . 'x';
            $q[$r += 2] = $q[$r += 2] + 5;
            $q[`id`] = $q[`id`] . 'x';
            $t[0] = $t[0] & "\x5F";
            $t[1] = "\x20" | $t[1];
            $p + 'q'.'r';
            "$a" * "$b" . " c";
            $s = "$"."t";
            $u = "{"."$v";
            $w = "\x4"."1";
            $w = "\X4"."1";
            $w = "\4"."1";
            $w = "\u"."{41}";
            $x = "$y->z"."a";

            class A
            {
                public function b()
                {
                    return [
                        fn () => self::b(),
                        (function () { return 1; })->call($this),
                        \Closure::bind(function () { return 1; }, $this),
                    ];
                }
            }

            function f($name, $nаme) {}
            \Foo\tеst();
            function test() {}
            echo "${соde}", $this->соde;

            $z = function () use ($y) {
                return get_defined_vars();
            };

            PHP;

        $expected = str_replace(['die()', '$z = function'], ['exit()', '$z = static function'], $source);

        self::assertSame($expected, $this->fix($source));
    }

    private function fix(string $source): string
    {
        $rules = array_map(static fn (string $fixer): string => 'symfony/'.$fixer, self::FIXERS);

        return (new MagoWorkspace())->fix(['Case' => $source], '8.5', $rules)['Case'];
    }
}
