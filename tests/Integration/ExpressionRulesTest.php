<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/** The operator, closure and expression rules, all at once. */
#[RequiresPhp('>= 8.5')]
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
            $t[0] = $t[0] & "\x5F";
            $t[1] = "\x20" | $t[1];
            $p + 'q'.'r';
            $s = "$"."t";
            $u = "{"."$v";
            $w = "\x4"."1";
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
