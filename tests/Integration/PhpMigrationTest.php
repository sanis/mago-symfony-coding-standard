<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\RuleMap;
use Sanis\MagoSymfony\Tests\Stress\Inputs;

final class PhpMigrationTest extends TestCase
{
    private const SOURCE = <<<'PHP'
        <?php

        /** @readonly */
        final class Bag {}

        list($a, $b) = $items;
        $a = isset($a) ? $a : 1;
        $b = $b ?? 0755;
        $f = function () use ($a) { return $a; };
        $r = rand();
        PHP;

    public function testOnlyTheAdditionalPresetEnablesTheMigrationRules(): void
    {
        $map = new RuleMap('php-migration');
        $codes = [];
        foreach ($map->entries as $entry) {
            $codes = [...$codes, ...$entry->rules];
        }

        $sources = ['Bag' => self::SOURCE];
        self::assertSame([], array_intersect($codes, (new MagoWorkspace())->issues($sources, '8.2')));
        self::assertSame([], array_diff($codes, $map->workspace()->issues($sources, '8.2')));
    }

    public function testBothPresetsSettleTogether(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $fixed = $mago->recipe(['Bag' => self::SOURCE], '8.2');
        self::assertSame(
            <<<'PHP'
                <?php

                final readonly class Bag
                {
                }

                [$a, $b] = $items;
                $a ??= 1;
                $b ??= 0o755;
                $f = static fn () => $a;
                $r = random_int(0, getrandmax());

                PHP,
            $fixed['Bag'],
        );
        self::assertSame([], $mago->issues($fixed, '8.2'));
        self::assertSame($fixed, $mago->recipe($fixed, '8.2'));
    }

    public function testReadonlyNeedsPhp82(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $sources = ['Bag' => '<?php /** @readonly */ class Bag { public function __construct(public int $n = 1) {} }'];
        $rules = ['symfony/phpdoc_readonly_class_comment_to_keyword'];
        self::assertSame(['Bag' => 0], $mago->report($sources, '8.1', $rules));
        self::assertSame($sources, $mago->fix($sources, '8.1', $rules));
        self::assertSame(['Bag' => 1], $mago->report($sources, '8.2', $rules));
        self::assertSame($sources, $mago->fix($sources, '8.2', $rules, safety: []));
    }

    public function testRandomCallsRespectScopeAndArity(): void
    {
        $source = <<<'PHP'
            <?php
            namespace Example;
            use function Other\mt_srand;
            function rand() {}
            rand();
            mt_srand(1);
            $this->mt_rand();
            Other\rand();
            mt_rand(...);
            mt_rand(1);
            mt_srand(1, 2);
            mt_getrandmax(1);
            PHP;
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/random_api_migration'];
        $shadowed = '<?php namespace Example; use function Other\\getrandmax; rand();';
        self::assertSame([0, 0], $mago->report([$source, $shadowed], '8.2', $rules));
        self::assertSame(
            ['<?php random_int(0, getrandmax()); \\random_int(1, 2); random_int($min, $max); srand();'],
            $mago->fix(['<?php rand(); \\rand(1, 2); mt_rand($min, $max); mt_srand();'], '8.2', $rules),
        );
    }

    public function testRandomCallsKeepReversedBoundsAndNamespaceBindings(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/random_api_migration'];
        $sources = [
            '<?php rand(10, 1); \\rand(-1, -2); mt_rand((+1_000), 0xff); \\mt_rand(0o10, 0b11);',
            '<?php namespace A { function random_int($a, $b) {} } namespace a { rand(1, 5); mt_rand(1, 5); }',
            '<?php namespace A; rand(1, 5); mt_srand(); namespace A; function rand() {} function srand() {}',
            '<?php namespace A { function getrandmax() {} } namespace A { rand(); mt_getrandmax(); }',
            '<?php namespace A; function mt_rand() {} function mt_srand() {} function mt_getrandmax() {} namespace A; mt_rand(1, 2); mt_srand(); mt_getrandmax();',
        ];
        self::assertSame([0, 0, 0, 0, 0], $mago->report($sources, '8.2', $rules));

        $prefix = '<?php namespace A { use function Other\\random_int; } namespace B { function random_int() {} } namespace A { ';
        self::assertSame(
            [
                $prefix.'random_int(1, 2); } namespace B { \\rand(); }',
                '<?php namespace B { function random_int() {} \\random_int(0, \\getrandmax()); }',
            ],
            $mago->fix(
                [
                    $prefix.'rand(1, 2); } namespace B { \\rand(); }',
                    '<?php namespace B { function random_int() {} \\rand(); }',
                ],
                '8.2',
                $rules,
            ),
        );
    }

    public function testQualifiedRandomCallsStayGlobalAfterSymfonyRunsAgain(): void
    {
        $source = <<<'PHP'
            <?php
            namespace Api {
                function random_int($min, $max) { return -1; }
                function srand($seed) {}
                function getrandmax() { return -1; }
            }
            namespace Api {
                function rand() {}
                function mt_rand() {}
                function mt_srand() {}
                function mt_getrandmax() {}
                \rand(1, 2);
                \mt_rand(1, 2);
                \mt_srand(1);
                \mt_getrandmax();
            }
            namespace Bounds { function getrandmax() { return -1; } }
            namespace Bounds { function rand() {} \rand(); }
            PHP;
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/random_api_migration', 'symfony/native_function_invocation'];
        self::assertSame([$source], $mago->fix([$source], '8.5', $rules));
    }

    public function testEachNestedPatternIsOneFix(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/list_syntax'];
        $plain = '<?php list($a, list($b, list($c))) = $row; foreach ($rows as list($x, list($y))) {}';
        self::assertSame([2], $mago->report([$plain], '8.2', $rules));

        $inner = <<<'PHP'
            <?php
            list($a,
                // @mago-ignore lint:symfony/list_syntax
                list($b)) = $row;
            PHP;
        $converted = <<<'PHP'
            <?php
            [$a,
                [$b]] = $row;
            PHP;
        $outer = <<<'PHP'
            <?php
            foreach ($rows as
                // @mago-ignore lint:symfony/list_syntax
                list($x,
                    list($y))) {}
            PHP;
        [$fixed, $assignment, $loop] = $mago->fix([$plain, $inner, $outer], '8.2', $rules);
        self::assertSame('<?php [$a, [$b, [$c]]] = $row; foreach ($rows as [$x, [$y]]) {}', $fixed);
        self::assertSame($converted, $assignment);
        self::assertSame($outer, $loop);
    }

    public function testCoalescingKeepsObservableReadsAndWrites(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/assign_null_coalescing_to_coalesce_equal', 'symfony/ternary_to_null_coalescing'];
        $source = <<<'PHP'
            <?php
            $a[print 'x'] = $a[print 'x'] ?? 1;
            $x = isset($a[print 'x']) ? $a[print 'x'] : null;
            $a[(string) $key] = $a[(string) $key] ?? 1;
            $x = isset($a[(string) $key]) ? $a[(string) $key] : null;
            $a["$key"] = $a["$key"] ?? 1;
            $x = isset($a["$key"]) ? $a["$key"] : null;
            $a[b"{$key}"] = $a[b"{$key}"] ?? 1;
            $x = isset($a["id-{$key}"]) ? $a["id-{$key}"] : null;
            $a[$key.'!'] = $a[$key.'!'] ?? 1;
            $x = isset($a['!'.$key]) ? $a['!'.$key] : null;
            $a[<<<KEY
            $key
            KEY] = $a[<<<KEY
            $key
            KEY] ?? 1;
            $x = isset($a[<<<KEY
            $key
            KEY]) ? $a[<<<KEY
            $key
            KEY] : null;
            $a[__LINE__] =
                $a[__LINE__] ?? 1;
            $x = isset($a[__LINE__])
                ? $a[__LINE__] : null;
            $a[$key()] = $a[$key()] ?? 1;
            $x = isset($a[$key()]) ? $a[$key()] : null;
            PHP;
        self::assertSame([0], $mago->report([$source], '8.1', $rules));
        self::assertSame(
            ['<?php $a["key"] ??= 1; $x = $a["key"] ?? null;'],
            $mago->fix(['<?php $a["key"] = $a["key"] ?? 1; $x = isset($a["key"]) ? $a["key"] : null;'], '8.1', $rules),
        );
        $pipe = <<<'PHP'
            <?php
            $a[$key |> $normalize] = $a[$key |> $normalize] ?? 1;
            $x = isset($a[$key |> $normalize]) ? $a[$key |> $normalize] : null;
            PHP;
        self::assertSame([0], $mago->report([$pipe], '8.5', $rules));
        $hooks = <<<'PHP'
            <?php
            class Cursor {
                public int $value { get => $this->value++; set { $this->value = $value; } }
                public function read($a) {
                    $this->value = $this->value ?? 1;
                    $a[$this->value] = $a[$this->value] ?? 1;
                    return isset($a[$this?->value]) ? $a[$this?->value] : null;
                }
            }
            PHP;
        self::assertSame([0], $mago->report([$hooks], '8.4', $rules));
        self::assertSame(['<?php $a->b ??= 1;'], $mago->fix(['<?php $a->b = $a->b ?? 1;'], '8.3', $rules));
    }

    #[RequiresPhp('>= 8.4.0')]
    public function testCoalescingSkipsOnlyThePropertyNamesWithHooks(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/assign_null_coalescing_to_coalesce_equal', 'symfony/ternary_to_null_coalescing'];
        $source = <<<'PHP'
            <?php
            class Bag {
                public int $count = 0 { get => $this->count++; }
                public function __construct(public int $size = 1 { get => $this->size; }) {}
                public function read($other) {
                    $this->x = $this->x ?? 1;
                    $other->count = $other->count ?? 1;
                    $x = isset($other->size) ? $other->size : 0;
                    return isset($this->x) ? $this->x : 0;
                }
            }
            PHP;
        $expected = strtr($source, [
            '$this->x = $this->x ?? 1' => '$this->x ??= 1',
            'isset($this->x) ? $this->x : 0' => '$this->x ?? 0',
        ]);

        self::assertSame([$expected], $mago->fix([$source], '8.4', $rules));
    }

    #[RequiresPhp('>= 8.5.0')]
    public function testCoalescingDistinguishesDefaultClosuresFromPropertyHooks(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/assign_null_coalescing_to_coalesce_equal', 'symfony/ternary_to_null_coalescing'];
        $source = <<<'PHP'
            <?php
            class Callbacks {
                public ?\Closure $plain = static function () {};
                public function __construct(public ?\Closure $x = static function () {}, public int $size = 1 { get => $this->size; }) {}
                public function read($default) {
                    $this->plain = $this->plain ?? $default;
                    $this->x = $this->x ?? $default;
                    $this->size = $this->size ?? 1;
                    $size = isset($this->size) ? $this->size : 0;
                    return isset($this->x) ? $this->x : $default;
                }
            }
            PHP;
        $expected = strtr($source, [
            '$this->plain = $this->plain ?? $default' => '$this->plain ??= $default',
            '$this->x = $this->x ?? $default' => '$this->x ??= $default',
            'isset($this->x) ? $this->x : $default' => '$this->x ?? $default',
        ]);

        self::assertSame([$expected], $mago->fix([$source], '8.5', $rules));
    }

    public function testTernaryKeepsTheIssetFallbackForAmbiguousStringOffsets(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/ternary_to_null_coalescing', 'symfony/assign_null_coalescing_to_coalesce_equal'];
        $source = <<<'PHP'
            <?php
            $options = 'off';
            $rows = [$options];

            return [
                isset($options['2fa']) ? $options['2fa'] : false,
                isset($options["+1day"]) ? $options["+1day"] : false,
                isset($rows[0][b' -01x']) ? $rows[0][ /* key */ b' -01x' /* end */ ] : false,
                isset($options[B"\t02x"]) ? $options[B"\t02x"] : false,
                isset($options["\x32fa"]) ? $options["\x32fa"] : false,
                isset($options["\u{32}fa"]) ? $options["\u{32}fa"] : false,
            ];
            PHP;
        $fixed = $mago->fix([$source], '8.3', $rules, safety: [])[0];
        self::assertSame([false, false, false, false, false, false], eval(substr($fixed, strlen('<?php'))));
        self::assertSame([0], $mago->report([$source], '8.3', $rules));
        self::assertSame(
            ['<?php $a["2fa"] ??= 1; $x = $a["01"] ?? false; $y = $a["key2"] ?? 0;'],
            $mago->fix(['<?php $a["2fa"] = $a["2fa"] ?? 1; $x = isset($a["01"]) ? $a["01"] : false; $y = isset($a["key2"]) ? $a["key2"] : 0;'], '8.3', $rules),
        );
    }

    public function testCoalescingPreservesIteratorTraversalsAndWrites(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/assign_null_coalescing_to_coalesce_equal', 'symfony/ternary_to_null_coalescing'];
        $source = <<<'PHP'
            <?php
            $ids = new class implements \IteratorAggregate {
                public int $count = 0;
                public function getIterator(): \Traversable {
                    yield ++$this->count;
                }
            };
            $m = [1 => 'A', 2 => 'B'];
            $read = isset($m[[...$ids][0]]) ? $m[[...$ids][0]] : null;
            $reads = $ids->count;
            $ids->count = 0;
            $m[[...$ids][0]] = $m[[...$ids][0]] ?? null;

            return [$read, $reads, $ids->count, $m[1] === $m[2]];
            PHP;
        $fixed = $mago->fix([$source], '8.3', $rules, safety: [])[0];
        self::assertSame(['B', 2, 2, true], eval(substr($fixed, strlen('<?php'))));
        self::assertSame([0], $mago->report([$source], '8.3', $rules));
        self::assertSame(
            ['<?php $m[$ids[0]] ??= [...$items]; $x = $m[C::KEY] ?? [...$items];'],
            $mago->fix(['<?php $m[$ids[0]] = $m[$ids[0]] ?? [...$items]; $x = isset($m[C::KEY]) ? $m[C::KEY] : [...$items];'], '8.3', $rules),
        );
    }

    public function testCoalescingKeepsGlobalVariableLookups(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/assign_null_coalescing_to_coalesce_equal', 'symfony/ternary_to_null_coalescing'];
        $source = <<<'PHP'
            <?php
            return (new class {
                public function read($name) {
                    return [
                        isset($GLOBALS[$name]) ? $GLOBALS[$name] : null,
                        isset(${'GLOBALS'}[$name]) ? ${'GLOBALS'}[$name] : null,
                    ];
                }
            })->read('this');
            PHP;
        $fixed = $mago->fix([$source], '8.3', $rules, safety: [])[0];
        self::assertSame([null, null], eval(substr($fixed, strlen('<?php'))));
        self::assertSame(
            ['<?php $globals[$k] ??= $GLOBALS[$k]; $x = C::$GLOBALS[$k] ?? $GLOBALS[$k];'],
            $mago->fix(['<?php $globals[$k] = $globals[$k] ?? $GLOBALS[$k]; $x = isset(C::$GLOBALS[$k]) ? C::$GLOBALS[$k] : $GLOBALS[$k];'], '8.3', $rules),
        );
        self::assertSame(
            ['<?php $GLOBALS[$k] += 1;'],
            (new MagoWorkspace())->fix(['<?php $GLOBALS[$k] = $GLOBALS[$k] + 1;'], '8.3', ['symfony/long_to_shorthand_operator']),
        );
    }

    public function testCoalescingPreservesRepeatedNameAndOffsetConversions(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/assign_null_coalescing_to_coalesce_equal', 'symfony/ternary_to_null_coalescing'];
        $operands = [
            '$GLOBALS[$key]',
            '$GLOBALS["name"]',
            '$GLOBALS[$key][0]',
            '$a[$GLOBALS[$key]]',
            '${"GLOB\x41LS"}[$key]',
            '$a[${"GLOBALS"}[$key]]',
            '${"ordinary"}',
            '${1}',
            'C::${"name"}',
            '$$key',
            '${$key}',
            '$a[$$key]',
            '$a[${C::$key}]',
            'C::${$key}',
            '$obj->{$key}',
            '$obj->{NAME ?? $key}',
            '$a[$obj->$key]',
            '$a[$obj?->$key]',
            '$a[~$key]',
            '$a[(int) $key]',
            '$a[(float) $key]',
            '$a[$keys[[...$ids][0]]]',
            '$a[$key ?? 0]',
            '$a[$key ? 1 : 2]',
        ];
        foreach (['==', '!=', '<>', '<', '>', '<=', '>=', '<=>'] as $operator) {
            $operands[] = '$a[$key '.$operator.' "x"]';
            $operands[] = '$a["x" '.$operator.' $key]';
        }
        foreach (['+', '-', '*', '/', '%', '**', '<<', '>>', '&', '|', '^'] as $operator) {
            $operands[] = '$a[$key '.$operator.' 1]';
        }
        $sources = [
            '<?php $obj->$key = $obj->$key ?? 1; $x = isset(${C::$key}) ? ${C::$key} : null;',
            '<?php $x = isset(${"this"}) ? ${"this"} : null;',
        ];
        foreach ($operands as $operand) {
            $sources[] = sprintf('<?php %1$s = %1$s ?? 1; $x = isset(%1$s) ? %1$s : null;', $operand);
        }
        self::assertSame(array_fill(0, count($sources), 0), $mago->report($sources, '8.3', $rules));
        self::assertSame(
            ['<?php $a[$key === "x"] ??= 1; $x = $a[$key !== "x"] ?? null;'],
            $mago->fix(['<?php $a[$key === "x"] = $a[$key === "x"] ?? 1; $x = isset($a[$key !== "x"]) ? $a[$key !== "x"] : null;'], '8.3', $rules),
        );
    }

    public function testArrowFunctionsRequireOneReturnAndKeepStringPunctuation(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/use_arrow_functions'];
        $sources = [
            '<?php $f = function () { return 1 ?>hidden<?php echo 2; };',
            '<?php $f = function () { return ?>hidden<?php echo 2; };',
            '<?php $f = function () { return 1; echo 2; };',
            '<?php $f = function () { return "Hi {$name}"; };',
        ];
        self::assertSame([0, 0, 0, 0], $mago->report($sources, '8.2', $rules));
        self::assertSame(
            [
                '<?php $f = fn ($name) => "Hi {$name}" ?>',
                '<?php $f = fn () => "$name;$name";',
            ],
            $mago->fix(
                [
                    '<?php $f = function ($name) { return "Hi {$name}"; } ?>',
                    '<?php $f = function () use ($name) { return "$name;$name"; };',
                ],
                '8.2',
                $rules,
            ),
        );
    }

    public function testArrowFunctionsKeepLineCommentTerminators(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        foreach (["// note\n", "# note\r\n"] as $comment) {
            self::assertSame(
                ['<?php $f = fn () '.$comment.'=> $x;'],
                $mago->fix(['<?php $f = function () '.$comment.'use ($x){ return $x; };'], '8.2', ['symfony/use_arrow_functions']),
            );
        }
    }

    public function testArrowFunctionsDistinguishMembersAndSuperglobalsFromCaptures(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/use_arrow_functions'];
        $source = <<<'PHP'
            <?php
            class C {
                function callbacks($x) {
                    $a = function () { return $_SERVER['REQUEST_TIME'] + $GLOBALS['offset']; };
                    $b = function () { return self::$counter + static::$items[0]; };
                    $c = function () use ($x) { return $this->compact($x); };
                    $d = function () { return $this?->get_defined_vars(); };
                    $e = function () { return self::compact(); };
                }
            }
            PHP;
        self::assertSame(
            <<<'PHP'
                <?php
                class C {
                    function callbacks($x) {
                        $a = fn () => $_SERVER['REQUEST_TIME'] + $GLOBALS['offset'];
                        $b = fn () => self::$counter + static::$items[0];
                        $c = fn () => $this->compact($x);
                        $d = fn () => $this?->get_defined_vars();
                        $e = fn () => self::compact();
                    }
                }
                PHP,
            $mago->fix([$source], '8.2', $rules)[0],
        );
        $dynamic = <<<'PHP'
            <?php
            class C {
                function callbacks() {
                    $a = function () { return self::$method(); };
                    $b = function () { return $class::$counter; };
                    $c = function () { return $this->$name; };
                    $d = function () { return $this?->$method(); };
                    $e = function () { return self::$$name; };
                }
            }
            PHP;
        self::assertSame([0], $mago->report([$dynamic], '8.2', $rules));
    }

    public function testArrowFunctionsLeaveIndirectCapturesAndConstantExpressionsAlone(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/use_arrow_functions'];
        $indirect = <<<'PHP'
            <?php
            namespace A;
            use function compact as collect;
            $a = function () use ($x) { return get_defined_vars(); };
            $b = function () use ($x) { return \GET_DEFINED_VARS(); };
            $c = function () use ($x) { return compact('x'); };
            $d = function () use ($x) { return \compact('x'); };
            $e = function () { return "${x}"; };
            $f = function () use ($x) { return collect('x'); };
            PHP;
        $constants = <<<'PHP'
            <?php
            const F = static function () { return 1; };
            class C {
                const CALLBACKS = [static function () { return 2; }];
                public Closure $callback = static function () { return 3; };
                public function run($callbacks = [static function () { return 4; }]) {}
            }
            PHP;
        self::assertSame([0, 0], $mago->report([$indirect, $constants], '8.5', $rules));
    }

    public function testNestedClosuresDoNotAddCapturesToTheEnclosingArrow(): void
    {
        $source = <<<'PHP'
            <?php
            $x = 9;
            $f = fn () => [get_defined_vars(), function ($x) { return $x; }];
            [$locals, $callback] = $f();

            return [$locals, $callback(4)];
            PHP;
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/use_arrow_functions'];
        $fixed = $mago->fix([$source], '8.5', $rules)[0];
        self::assertSame([[], 4], eval(substr($fixed, strlen('<?php'))));
        self::assertSame($source, $fixed);
        self::assertSame(
            [str_replace('function ($x) { return $x; }', 'fn ($x) => $x', $source)],
            $mago->fix([$source], '8.6', $rules),
        );
    }

    public function testNestedSignaturesDoNotIntroduceCaptures(): void
    {
        $source = <<<'PHP'
            <?php
            $x = 9;
            $f = function ($cb = static function ($x) { return $x; }) { return $x ?? 2; };
            $g = function (#[Callback(static function ($x) { return $x; })] $cb) { return $x ?? 2; };
            $h = function ($cb = static function () { return fn ($x) => $x; }) { return $x ?? 2; };
            PHP;
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/use_arrow_functions'];
        self::assertSame([0], $mago->report([$source], '8.5', $rules));
        self::assertSame([$source], $mago->fix([$source], '8.5', $rules));
    }

    public function testPipeOperandsRemainClosuresOnEveryWorkerVersion(): void
    {
        $source = <<<'PHP'
            <?php
            $a = $v |> function ($x) { return $x; };
            $b = $v |> static function ($x) { return $x; };
            $c = $v |> #[Pure] static function ($x) { return $x; };
            PHP;
        $mago = new MagoWorkspace(preset: 'php-migration');
        self::assertSame([0], $mago->report([$source], '8.5', ['symfony/use_arrow_functions']));
    }

    public function testReadonlyChecksTheWholeDeclaration(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/phpdoc_readonly_class_comment_to_keyword'];
        $sources = [
            '<?php /** @readonly */ class A { public string $name { get => $this->name; } }',
            '<?php /** @readonly */ class A { public function __construct(public string $name { set => trim($value); }) {} }',
            '<?php /** @readonly */ class A { public function __construct(public int &$n) {} }',
            '<?php /** @readonly */ class A { public int $a, $b = 2; }',
            '<?php class B {} /** @readonly */ class A extends B {}',
            '<?php /** @readonly */ class A {} class B extends A {}',
            '<?php namespace App; /** @readonly */ class Result {} class View extends \\App\\RESULT {}',
            '<?php namespace App; /** @readonly */ class Result {} namespace UI; use App\\Result as Base; class View extends Base {}',
            '<?php interface I { public int $n { set; } } /** @readonly */ class A implements I { public int $n; }',
            '<?php namespace App; interface Marker {} interface I { public int $n { get; set; } } interface Child extends Marker, I {} /** @readonly */ class A implements Marker, Child { public function __construct(public int $n) {} }',
            '<?php namespace Lib; interface I { public int $n { set; } } namespace App; use Lib\\I as Writable; /** @readonly */ class A implements Writable { public int $n; }',
            '<?php namespace Lib; interface I { public int $n { set; } } namespace App; /** @readonly */ class A implements \\Lib\\I { public int $n; }',
            '<?php trait T { public int $n; } /** @readonly */ class A { use T; }',
            '<?php #[AllowDynamicProperties] /** @readonly */ final class A {}',
            '<?php /** @readonly */ #[AllowDynamicProperties] class A {}',
        ];
        self::assertSame(array_fill_keys(array_keys($sources), 0), $mago->report($sources, '8.4', $rules));
        self::assertSame(
            ['<?php readonly  class A {}'],
            $mago->fix(['<?php readonly /** @readonly */ class A {}'], '8.4', $rules),
        );
    }

    public function testUnrelatedNamesDoNotPreventReadonlyConversion(): void
    {
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = ['symfony/phpdoc_readonly_class_comment_to_keyword'];
        $sources = [
            '<?php namespace App; /** @readonly */ final class Result {} class View extends \\Vendor\\Result {}',
            '<?php namespace Lib; interface I { public int $n { set; } } namespace App; interface I {} /** @readonly */ class A implements I { public int $n; }',
            '<?php namespace App; /** @readonly */ class A implements \\Vendor\\Marker {}',
        ];
        self::assertSame([1, 1, 1], $mago->report($sources, '8.4', $rules));
    }

    #[RequiresPhp('>= 8.5.0')]
    public function testStressIncludesMigrationCasesAloneAndTogether(): void
    {
        $inputs = new Inputs(['long_to_shorthand_operator', 'use_arrow_functions']);
        self::assertSame(['php-migration'], $inputs->presets);
        self::assertContains('<?php foo(function(){return 1;});', $inputs->ofRule['use_arrow_functions']);
        self::assertContains('<?php foo(function(){return 1;});', $inputs->common);
        self::assertNotEmpty($inputs->ofRule['long_to_shorthand_operator']);
    }

    public function testNoReportForUnsafeRewrites(): void
    {
        $source = <<<'PHP'
            <?php
            /** @readonly */
            class Untyped { public $field; }
            /** @readonly */
            class Defaults { public int $field = 1; }
            /** @readonly */
            class Shared { public static int $field; }
            /** @readonly */
            class Promoted { public function __construct(public $field) {} }
            $a[foo()] = $a[foo()] ?? 1;
            $x = isset($a[$i = 1]) ? $a[$i = 1] : null;
            $f = function (): void { return; };
            $h = function () { return $outside ?? 1; };
            $g = function () use (/* keep */ $a) { return $a; };
            PHP;
        $mago = new MagoWorkspace(preset: 'php-migration');
        $rules = [
            'symfony/assign_null_coalescing_to_coalesce_equal',
            'symfony/ternary_to_null_coalescing',
            'symfony/use_arrow_functions',
            'symfony/phpdoc_readonly_class_comment_to_keyword',
        ];
        self::assertSame([0], $mago->report([$source], '8.2', $rules));
    }
}
