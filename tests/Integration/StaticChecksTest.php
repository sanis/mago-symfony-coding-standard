<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Application\Project;

/** The analyzer checks have no corresponding fixer or changes to apply. */
final class StaticChecksTest extends TestCase
{
    private const PRESETS = ['mago.toml', 'static-checks.toml'];
    private const ARGUMENT = 'symfony-arguments/invalid-argument';
    private const CATCH = 'symfony-catches/already-caught';
    private const DATE = 'symfony-dates/invalid-date';
    private const REGEX = 'symfony-regex/invalid-pattern';
    private const UNUSED = 'symfony-functions/unused-result';
    private const GENERICS = 'symfony-generics/missing-arguments';

    /** @param list<string> $expected */
    #[TestWith([null, []])]
    #[TestWith(['symfony-regex', [self::REGEX]])]
    #[TestWith(['symfony-functions', [self::UNUSED]])]
    #[TestWith(['symfony-generics', [self::GENERICS]])]
    #[TestWith(['symfony-arguments', [self::ARGUMENT]])]
    #[TestWith(['symfony-catches', [self::CATCH]])]
    #[TestWith(['symfony-dates', [self::DATE]])]
    #[TestWith(['preset', [self::ARGUMENT, self::CATCH, self::DATE, self::UNUSED, self::GENERICS, self::REGEX]])]
    public function testOnlyTheRequestedChecksRun(?string $plugin, array $expected): void
    {
        $code = <<<'CODE'
            <?php
            /**
             * @template K
             * @template V
             */
            interface Collection {}
            function run(Collection $items, array $lines, string $value): void {
                preg_match('/[/u', $value);
                array_map('trim', $lines);
                try { throw new Exception(); } catch (Throwable $e) {} catch (RuntimeException $e) {}
                new DateTimeImmutable('2025-17-90');
                explode('', $value);
            }
            CODE;
        $presets = 'preset' === $plugin ? self::PRESETS : ['mago.toml'];
        $extra = null === $plugin || 'preset' === $plugin ? '' : sprintf('[analyzer]'."\n".'plugins = ["%s"]', $plugin);
        $project = new Project(['src/Run.php' => $code], $presets, $extra);

        self::assertSame(array_map(static fn (string $code): string => 'src/Run.php '.$code, $expected), self::issues($project));
    }

    public function testOnlyCertainPatternsAreCompiled(): void
    {
        $project = new Project([
            'src/Bad.php' => <<<'CODE'
                <?php
                namespace Example;
                use function preg_match as matches;
                const START = '/[';
                function bad(string $s, callable $callback): void {
                    matches(subject: $s, pattern: START . '/u');
                    \PREG_MATCH_ALL('/(/', $s);
                    preg_grep('/[/', []);
                    preg_split('/[/', $s);
                    preg_replace(['/(/', '/ok/', $s, '/[/'], '', $s);
                    preg_filter(['x' => '/[/'], '', $s);
                    preg_replace_callback(pattern: ['/[/'], subject: $s, callback: $callback);
                    preg_replace_callback_array(['/ok/' => $callback, '/[/' => $callback], $s);
                }
                CODE,
            'src/Good.php' => <<<'CODE'
                <?php
                function good(string $s, callable $callback, bool $flag): void {
                    preg_match('/['.$s.']/', $s);
                    preg_match($flag ? '/ok/' : '/[/', $s);
                    preg_match(subject: '/[/', pattern: '/ok/');
                    preg_match('/(?R)/', $s);
                    preg_replace(['/[/' => '/ok/'], '/[/', $s);
                    preg_replace_callback_array([$s => $callback], $s);
                    preg_quote('/[/');
                    $callable = preg_match(...);
                }
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 9, 'src/Bad.php '.self::REGEX), self::issues($project));
    }

    public function testNamespacedFunctionsDoNotFallBackToBuiltins(): void
    {
        $project = new Project([
            'src/Local.php' => <<<'CODE'
                <?php
                namespace Local;
                function preg_match(string $pattern, string $subject): void {}
                function array_map(string $callback, array $array): void {}
                CODE,
            'src/Calls.php' => <<<'CODE'
                <?php
                namespace Local;
                preg_match('/[/', '');
                array_map('trim', []);
                namespace\preg_match('/[/', '');
                \Local\array_map('trim', []);
                namespace Other;
                use function Local\preg_match;
                use function Local\array_map as map;
                preg_match('/[/', '');
                map('trim', []);
                CODE,
            'src/Global.php' => <<<'CODE'
                <?php
                namespace Local;
                use function array_map as transform;
                transform(array: ['a'], callback: 'trim');
                \preg_match('/[/', '');
                CODE,
        ], self::PRESETS);

        self::assertSame(['src/Global.php '.self::UNUSED, 'src/Global.php '.self::REGEX], self::issues($project));
    }

    public function testOnlyFailingAlternativesAreReportedWithKnownListPositions(): void
    {
        $project = new Project([
            'src/Patterns.php' => <<<'CODE'
                <?php
                function patterns(bool $flag, string $s, callable $callback): void {
                    preg_match($flag ? '/[/' : '/(/', $s);
                    preg_replace([9 => '/ok/', 2 => '/[/'], '', $s);
                    preg_filter(['/ok/', $flag ? '/[/' : '/(/'], '', $s);
                    preg_replace_callback(['pattern' => $flag ? '/[/' : '/(/'], $callback, $s);
                    preg_replace_callback_array(['/ok/' => $callback, '/[/' => $callback], $s);
                    preg_split($flag ? '/[/' : '/ok/', $s);
                    preg_replace([$flag ? '/ok/' : '/[/'], '', $s);
                    preg_filter(['key' => $flag ? '/[/' : '/ok/'], '', $s);
                    preg_replace_callback([$flag ? $s : '/[/'], $callback, $s);
                }
                CODE,
        ], self::PRESETS);

        self::assertEqualsCanonicalizing(
            [
                'The pattern passed to preg_match() does not compile.',
                'The pattern passed to preg_replace() does not compile.',
                'The pattern at array entry 2 passed to preg_filter() does not compile.',
                'The pattern passed to preg_replace_callback() does not compile.',
                'The pattern passed to preg_replace_callback_array() does not compile.',
            ],
            self::messages($project, self::REGEX, 'analyze'),
        );
    }

    public function testDiscardedCallsRequireKnownCallbackEffectsAndNoOutputArgument(): void
    {
        $project = new Project([
            'src/Discarded.php' => <<<'CODE'
                <?php
                function discard(array $lines): void {
                    array_map('trim', $lines);
                    array_map(strtolower(...), $lines);
                    array_filter($lines);
                    array_filter(callback: 'is_string', array: $lines);
                    array_reduce($lines, 'max', 0);
                    str_replace('a', 'b', $lines);
                }
                CODE,
            'src/Used.php' => <<<'CODE'
                <?php
                function useResults(array $lines, callable $callback): array {
                    array_map('var_dump', $lines);
                    array_map($callback, $lines);
                    array_map(fn ($line) => print $line, $lines);
                    array_map('strlen', $lines, $lines);
                    array_map(trim(...), $lines, $lines, $lines);
                    array_map('\\\\trim', $lines);
                    array_filter($lines, 'strcmp');
                    array_filter($lines, $callback);
                    array_reduce($lines, $callback);
                    array_filter(...$lines);
                    str_replace('a', 'b', $lines, $count);
                    str_ireplace(subject: $lines, count: $count, replace: 'b', search: 'a');
                    sort($lines);
                    json_decode('null', flags: JSON_THROW_ON_ERROR);
                    trigger_error('warning');
                    $trimmed = array_map('trim', $lines);
                    print_r(array_filter($trimmed));
                    return array_map('trim', $trimmed);
                }
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 6, 'src/Discarded.php '.self::UNUSED), self::issues($project));
    }

    public function testOptionalAndVariadicCallbackParametersAndGlobalNames(): void
    {
        $project = new Project([
            'src/Callbacks.php' => <<<'CODE'
                <?php
                namespace App;
                use function trim as strip;
                function trim(string $value): string { echo $value; return $value; }
                function discard(array $lines): void {
                    array_map('trim', ['!x!'], ['!']);
                    array_map('\TRIM', $lines);
                    array_map(\trim( ... ), $lines);
                    array_map(strip( /* first class */ ... ), ['!x!'], ['!']);
                    array_map('array_keys', [[1]], [1], [true]);
                    array_map('min', [[1, 2]]);
                    array_map(max(...), [1], [2], [3]);
                    array_map('array_merge', [[1]], [[2]], [[3]], [[4]]);
                    array_filter($lines, '\ltrim');
                    array_reduce($lines, \rtrim( ... ), 'text');
                }
                CODE,
            'src/Local.php' => <<<'CODE'
                <?php
                namespace App;
                array_map(trim(...), ['x']);
                array_map('App\trim', ['x']);
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 10, 'src/Callbacks.php '.self::UNUSED), self::issues($project));
    }

    public function testGroupingPreservesDirectCallsAndFirstClassCallbacks(): void
    {
        $project = new Project([
            'src/Discarded.php' => <<<'CODE'
                <?php
                namespace App;
                use function trim as strip;
                function discard(array $lines): void {
                    (array_map('trim', $lines));
                    array_map(((strip( ... ))), $lines);
                    ((array_filter(callback: (\is_string(...)), array: $lines)));
                    (array_reduce($lines, (max(...)), 0));
                    ((str_replace('a', 'b', $lines)));
                    (str_ireplace('a', 'b', $lines));
                }
                CODE,
            'src/Used.php' => <<<'CODE'
                <?php
                function consume(array $lines, callable $factory): array {
                    ($mapped = (array_map('trim', $lines)));
                    print_r((array_filter($mapped)));
                    (str_replace('a', 'b', $lines, $count));
                    (array_map((strlen(...)), $lines, $lines));
                    (array_map(($factory(trim(...))), $lines));
                    (array_map((var_dump(...)), $lines));
                    return (str_ireplace('a', 'b', $mapped));
                }
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 6, 'src/Discarded.php '.self::UNUSED), self::issues($project));
    }

    public function testStringCallbacksCanBeEffectfulGlobalFunctionsOnOlderTargets(): void
    {
        $project = new Project([
            'src/Functions.php' => <<<'CODE'
                <?php
                function str_contains(string $text, string $needle): bool { echo $text; return true; }
                function array_key_first(array $items): int { print_r($items); return 0; }
                CODE,
            'src/Calls.php' => <<<'CODE'
                <?php
                namespace App;
                array_map('str_contains', ['ab'], ['a']);
                array_map('\STR_CONTAINS', ['ab'], ['a']);
                array_map('array_key_first', [[1]]);
                array_map('\array_key_first', [[1]]);
                array_filter(['a'], 'is_string');
                CODE,
        ], self::PRESETS);

        self::assertSame(['The return value of array_filter() is discarded.'], self::messages($project, self::UNUSED, '--allow-unsupported-php-version', '--php-version', '7.2', 'analyze'));
    }

    /** @param list<string> $expected */
    #[TestWith(['5.2', []])]
    #[TestWith(['5.6', [self::UNUSED, self::REGEX]])]
    #[TestWith(['7.0', [self::UNUSED, self::REGEX, self::REGEX]])]
    public function testDirectFunctionsAndCallbacksShareTargetAvailability(string $version, array $expected): void
    {
        $project = new Project([
            'src/Calls.php' => <<<'CODE'
                <?php
                array_map('lcfirst', array('Word'));
                preg_filter('/[/', '', 'word');
                preg_replace_callback_array(array('/[/' => 'implode'), 'word');
                CODE,
        ], self::PRESETS);

        self::assertSame(array_map(static fn (string $code): string => 'src/Calls.php '.$code, $expected), self::issues($project, $version));
    }

    #[TestWith(['7.2', 0, 0, 0, 0])]
    #[TestWith(['7.3', 2, 0, 0, 0])]
    #[TestWith(['7.4', 2, 0, 0, 0])]
    #[TestWith(['8.0', 2, 3, 0, 0])]
    #[TestWith(['8.1', 2, 3, 1, 0])]
    #[TestWith(['8.3', 2, 3, 1, 0])]
    #[TestWith(['8.4', 2, 3, 1, 4])]
    public function testOnlyBuiltinsAvailableOnTheTargetArePure(string $version, int $keys, int $strings, int $firstClass, int $predicates): void
    {
        $project = new Project([
            'src/Keys.php' => <<<'CODE'
                <?php
                array_map('array_key_first', [[1]]);
                array_map('\array_key_last', [[1]]);
                CODE,
            'src/Strings.php' => <<<'CODE'
                <?php
                array_map('str_contains', ['ab'], ['a']);
                array_map('\STR_STARTS_WITH', ['ab'], ['a']);
                array_map('str_ends_with', ['ab'], ['b']);
                CODE,
            'src/FirstClass.php' => <<<'CODE'
                <?php
                array_map((str_contains(...)), ['ab'], ['a']);
                CODE,
            'src/Predicates.php' => <<<'CODE'
                <?php
                (array_any(['a' => 'ab'], 'str_contains'));
                (array_all(['a' => 'ab'], '\str_starts_with'));
                (array_find(['b' => 'ab'], (str_ends_with(...))));
                (array_find_key(['b' => 'ab'], 'str_contains'));
                CODE,
        ], self::PRESETS);

        self::assertSame(
            [
                ...array_fill(0, $firstClass, 'src/FirstClass.php '.self::UNUSED),
                ...array_fill(0, $keys, 'src/Keys.php '.self::UNUSED),
                ...array_fill(0, $predicates, 'src/Predicates.php '.self::UNUSED),
                ...array_fill(0, $strings, 'src/Strings.php '.self::UNUSED),
            ],
            self::issues($project, $version),
        );
    }

    #[TestWith(['5.2', 0, 0, 0])]
    #[TestWith(['5.3', 1, 0, 0])]
    #[TestWith(['5.4.31', 1, 0, 0])]
    #[TestWith(['5.4.32', 1, 2, 0])]
    #[TestWith(['5.5.15', 1, 0, 0])]
    #[TestWith(['5.5.16', 1, 2, 0])]
    #[TestWith(['7.4', 1, 2, 0])]
    #[TestWith(['8.0', 1, 2, 1])]
    public function testCallbackFormsMustBeSupportedByTheTarget(string $version, int $qualified, int $binary, int $nullable): void
    {
        $project = new Project([
            'src/Always.php' => <<<'CODE'
                <?php
                array_filter(array('x'));
                array_map(null, array('x'));
                array_map('ucwords', array('one two'));
                CODE,
            'src/Binary.php' => <<<'CODE'
                <?php
                array_map('UCWORDS', array('one-two'), array('-'));
                array_reduce(array('-'), '\ucwords', 'one-two');
                CODE,
            'src/Nullable.php' => '<?php array_filter(array("x"), null);',
            'src/Qualified.php' => <<<'CODE'
                <?php
                array_map('\trim', array(' x '));
                CODE,
        ], self::PRESETS);

        self::assertSame(
            [
                ...array_fill(0, 3, 'src/Always.php '.self::UNUSED),
                ...array_fill(0, $binary, 'src/Binary.php '.self::UNUSED),
                ...array_fill(0, $nullable, 'src/Nullable.php '.self::UNUSED),
                ...array_fill(0, $qualified, 'src/Qualified.php '.self::UNUSED),
            ],
            self::issues($project, $version),
        );
    }

    public function testDiscardedCallbacksWithSimpleReturnExpressions(): void
    {
        $project = new Project([
            'src/Discarded.php' => <<<'CODE'
                <?php
                namespace Example;
                use function trim as strip;
                function discard(string $header, string $prefix, ?string $suffix): void {
                    array_map(static fn (string $line): string => trim($line), [$header]);
                    array_filter([$header], static fn (string $line): bool => '' !== $line);
                    array_map(function (string $line) use ($prefix) { return $prefix.strip($line); }, [$header]);
                    array_map(fn (string $s) => [$s, 'suffix' => $suffix ?? ''], [$header]);
                    array_map((fn (int $i) => $i > 0 && !($i % 2) ? (string) ($i / 2) : ''), [4]);
                    array_reduce([1, 2], static fn (int $sum, int $n): int => $sum + $n * 2, 0);
                    array_map(fn ($value) => $value, [$header]);
                    array_map(fn (string $s) => htmlspecialchars(strtolower($s)), [$header]);
                    array_map(fn (int $i) => abs(-$i), [1]);
                    array_filter([$header], function ($line) { return true; });
                    array_filter([new \stdClass()], 'is_object');
                    array_map(fn ($n) => $n + 1, [1]);
                    array_map(fn ($x) => $x !== null, [$suffix]);
                }
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 13, 'src/Discarded.php '.self::UNUSED), self::issues($project));
    }

    public function testCallbackObjectConversionsDependOnTheReceivingParameter(): void
    {
        $project = new Project([
            'src/Discarded.php' => <<<'CODE'
                <?php
                /** @param list<object> $objects */
                function discard(array $objects, object $item, array $unknown): void {
                    array_filter([null, new stdClass()], static fn (?object $v): bool => $v !== null);
                    array_map(fn (string $s, object $v) => $s, ['x'], $objects);
                    array_map(function (object $v, string $s) { return $s; }, ['k' => $item], ['x']);
                    array_map(fn ($v) => $v, [$item]);
                    array_reduce($objects, fn (int $n, object $v) => $n + 1, 0);
                    array_reduce(initial: $item, callback: fn (object|int $carry, int $v) => $v, array: [1, 2]);
                    array_any($objects, fn (object $v, int $key) => $v !== null);
                    array_filter($objects, is_countable(...));
                    array_map('htmlspecialchars', $unknown);
                }
                CODE,
            'src/Conversions.php' => <<<'CODE'
                <?php
                /** @param array<string, Stringable> $items */
                function convert(array $items, Stringable $item): void {
                    array_map(fn (object $v, string $s) => $s, [$item], $items);
                    array_map('trim', ['x'], ['k' => $item]);
                    array_map(htmlspecialchars(...), [$item]);
                    array_reduce([1], fn (string $carry, int $v) => $carry, $item);
                    array_reduce([$item], fn (int $carry, string $v) => $carry, 0);
                    array_reduce([1, 2], fn (string $carry, int $v) => $item, '');
                    array_reduce([1, 2], function ($carry, $v) use ($item) { return $item; });
                    array_reduce([$item], 'max', 0);
                }
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 9, 'src/Discarded.php '.self::UNUSED), self::issues($project));
    }

    public function testTemplateBoundsExposeCallbackObjectConversions(): void
    {
        $project = new Project([
            'src/Conversions.php' => <<<'CODE'
                <?php
                /**
                 * @template T of list<Stringable>
                 * @template U of array<string, Stringable>
                 * @param T $items
                 * @param U $named
                 */
                function convert(array $items, array $named): void {
                    array_map('htmlspecialchars', $items);
                    array_map(trim(...), $named);
                    array_filter($items, fn (string $s) => $s !== '');
                    array_reduce($named, function (int $n, string $s) { return $n; }, 0);
                    array_map('max', ['x'], $items);
                }
                CODE,
            'src/Intersections.php' => <<<'CODE'
                <?php
                /**
                 * @template T
                 * @param list<T&Stringable> $items
                 * @param array<string, T&Stringable> $named
                 * @param T&Stringable $initial
                 */
                function convertIntersections(array $items, array $named, $initial): void {
                    array_map('htmlspecialchars', $items);
                    array_map(trim(...), $named);
                    array_filter($items, fn (string $s) => $s !== '');
                    array_reduce($named, function (int $n, string $s) { return $n; }, 0);
                    array_reduce(['x'], fn (string $carry, string $s) => $s, $initial);
                    array_map('max', ['x'], $items);
                    array_any($named, min(...));
                    array_map('array_keys', [['x']], [$initial]);
                }
                CODE,
            'src/Discarded.php' => <<<'CODE'
                <?php
                /**
                 * @template T of list<Stringable>
                 * @template U of list<mixed>
                 * @template V
                 * @param T $objects
                 * @param U $unknown
                 * @param list<V&Stringable> $intersected
                 */
                function discard(array $objects, array $unknown, array $intersected): void {
                    array_filter($objects, 'is_object');
                    array_map(fn (Stringable $item) => $item, $objects);
                    array_map('htmlspecialchars', $unknown);
                    array_reduce($unknown, 'min', 0);
                    array_filter($intersected, 'is_object');
                    array_map(fn (Stringable $item) => $item, $intersected);
                }
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 6, 'src/Discarded.php '.self::UNUSED), self::issues($project));
    }

    public function testLooseCallbackComparisonsCanInvokeStringConversion(): void
    {
        $project = new Project([
            'src/Comparisons.php' => <<<'CODE'
                <?php
                function compare(Stringable $item): void {
                    array_map('max', [$item], ['x']);
                    array_map(min(...), ['x'], ['y'], [$item]);
                    array_map('min', [[$item, 'x']]);
                    array_filter([['x', $item]], max(...));
                    array_any(['x' => $item], 'max');
                    array_all(['x' => $item], min(...));
                    array_find(['x' => $item], 'min');
                    array_find_key(['x' => $item], max(...));
                    array_reduce(['x'], min(...), $item);
                    array_map('array_keys', [['x']], [$item]);
                    array_map(array_keys(...), [['k' => $item]], ['x'], [false]);
                    array_map('array_keys', [['x'], ['y']], [$item, $item], [true]);
                    array_reduce([$item], 'array_keys', ['x']);
                    array_reduce(initial: [$item], callback: array_keys(...), array: ['x']);
                    array_find(['x' => [$item]], 'array_keys');
                }
                CODE,
            'src/Discarded.php' => <<<'CODE'
                <?php
                function discard(Stringable $item): void {
                    array_map('array_keys', [[$item]]);
                    array_map(array_keys(...), [[$item]], [$item], [true]);
                    array_map('array_keys', ['a' => [$item]], ['b' => $item], ['c' => true]);
                    array_map('array_keys', [['x']], ['x']);
                    array_map('max', ['x'], ['y']);
                    array_map('array_values', [[$item]]);
                }
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 6, 'src/Discarded.php '.self::UNUSED), self::issues($project));
    }

    public function testNestedVariadicCallsCheckEveryArgument(): void
    {
        $project = new Project([
            'src/Discarded.php' => <<<'CODE'
                <?php
                array_map(fn (int $n) => max(0, $n), [1]);
                array_map(function (float $n) { return min(0, $n, 1.5); }, [2.0]);
                array_map(fn (array $a) => array_merge($a, [42]), [[1]]);
                array_map(function (array $a) { return array_replace($a, [2], [3]); }, [[1]]);
                CODE,
            'src/Skipped.php' => <<<'CODE'
                <?php
                array_map(fn (int $n) => max($n), [1]);
                array_map(fn (int $n) => min(0, $n, '1'), [1]);
                array_map(fn (array $a) => array_merge($a, [2], 3), [[1]]);
                array_map(fn (array $a) => array_replace($a, [2], [print 1]), [[1]]);
                array_map(fn (string $s) => trim(string: $s), ['x']);
                array_map(fn (int $n = 0) => $n, [1]);
                array_map(fn (array $a) => array_keys($a, 1, true), [[1]]);
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 4, 'src/Discarded.php '.self::UNUSED), self::issues($project));
    }

    public function testCallbacksWithEffectsOrUncertainOperandsAreSkipped(): void
    {
        $project = new Project([
            'src/Effects.php' => <<<'CODE'
                <?php
                namespace Example;
                function trim(string $s): string { echo $s; return $s; }
                function run(array $items, object $object, int $n, callable $f): void {
                    array_map(fn (string $s) => trim($s), ['x']);
                    array_map(fn ($x) => $f($x), $items);
                    array_map(fn ($x) => $object->read($x), $items);
                    array_map(fn ($x) => Reader::read($x), $items);
                    array_map(fn ($x) => new Reader($x), $items);
                    array_map(fn ($x) => $object->value, $items);
                    array_map(fn ($x) => $x[0], $items);
                    array_map(fn ($x) => $x = 1, $items);
                    array_map(fn ($x) => ++$x, $items);
                    array_map(fn ($x) => $x++, $items);
                    array_map(fn (&$x) => $x, $items);
                    array_map(fn &($x) => 42, $items);
                    array_map(function ($x) use (&$n) { return $n; }, $items);
                    array_map(function ($x) { return; }, $items);
                    array_map(fn (string $s) => $s, [$object]);
                    array_map('htmlspecialchars', [$object]);
                    array_map(fn ($x): string => $object, $items);
                    array_map(function (&$x) { return $x; }, $items);
                    array_map(function ($x) { echo $x; return $x; }, $items);
                    array_map(fn ($x) => yield $x, $items);
                    array_map(fn ($x) => throw new \Exception(), $items);
                    array_map(fn ($x) => include $x, $items);
                    array_map(fn ($x) => print $x, $items);
                    array_map(fn ($x) => exit($x), $items);
                    array_map(fn ($x) => (string) $object, $items);
                    array_map(fn ($x) => ''.$object, $items);
                    array_map(fn ($x) => (string) $x, $items);
                    array_map(fn ($x) => $x + 1, $items);
                    array_map(fn ($x) => $x < 0, $items);
                    array_map(fn ($x) => [print $x], $items);
                    array_map(fn ($x) => [$object => $x], $items);
                    array_map(fn ($x) => $x ? 1 : print $x, $items);
                    array_map(fn ($x) => $x ?? print $n, $items);
                    array_map(fn (int $x) => $x / $n, [1]);
                    array_map(fn (int $x) => $x % $n, [1]);
                    array_map(fn (int $x) => $x / 0, [1]);
                    array_map(fn (int $x) => $x % 0, [1]);
                    array_map(fn ($x) => \trim($object), $items);
                    array_map(fn ($x) => strlen('a', 'b'), $items);
                    array_map(fn ($x) => strlen(print $x), $items);
                    array_map(fn ($x) => array_push($items, $x), $items);
                    array_map(fn ($x) => explode('', 'x'), $items);
                    array_map(fn ($x) => sprintf($x), $items);
                    array_map(fn ($a, $b) => $a, $items);
                    array_map(fn ($x) => $undefined, $items);
                    array_map(fn ($x) => $x, ...$items);
                    array_filter($items, fn ($x) => true, ARRAY_FILTER_USE_KEY);
                    $result = array_map(fn ($x) => $x, $items);
                }
                CODE,
        ], self::PRESETS);

        self::assertSame([], self::messages($project, self::UNUSED, 'analyze'));
    }

    public function testBuiltinCallbacksRequireSafeSignatures(): void
    {
        $project = new Project([
            'src/Discarded.php' => <<<'CODE'
                <?php
                array_map('htmlspecialchars', ['x']);
                array_map('\HTMLENTITIES', ['x'], [3], ['UTF-8'], [true]);
                array_map(html_entity_decode(...), ['x'], [3], ['UTF-8']);
                array_map('htmlspecialchars_decode', ['x'], [3]);
                array_map('urlencode', ['x']);
                array_map('base64_decode', ['YQ==']);
                array_map(stripcslashes(...), ['x']);
                array_filter(['x'], 'is_resource');
                array_filter([[1]], fn ($v) => is_iterable($v));
                array_filter([[1]], 'is_countable');
                array_map('substr', ['abc'], [1]);
                array_map('array_slice', [[1]], [0], [1], [true]);
                array_filter([[1]], 'array_is_list');
                array_map('abs', [-1]);
                array_map(sqrt(...), [1]);
                CODE,
            'src/Skipped.php' => <<<'CODE'
                <?php
                array_map('htmlspecialchars', ['x'], [3], ['UTF-8'], [true], [1]);
                array_map('html_entity_decode', ['x'], [3], ['UTF-8'], [true]);
                array_map('htmlspecialchars_decode', ['x'], [3], [1]);
                array_map('substr', ['x']);
                array_map('array_slice', [[1]]);
                array_map('abs', [1], [1]);
                array_map('sprintf', ['%s'], ['x']);
                array_map('vsprintf', ['%s'], [['x']]);
                array_map('array_push', [[1]], [1]);
                array_map('array_shift', [[1]]);
                array_map('explode', [''], ['x']);
                array_map('intdiv', [1], [0]);
                array_map('str_shuffle', ['x']);
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 15, 'src/Discarded.php '.self::UNUSED), self::issues($project));
    }

    #[TestWith(['5.1', 0])]
    #[TestWith(['5.2.2', 1])]
    #[TestWith(['5.2.3', 2])]
    #[TestWith(['5.3', 3])]
    #[TestWith(['7.0', 3])]
    #[TestWith(['7.1', 4])]
    #[TestWith(['7.3', 5])]
    #[TestWith(['8.0', 5])]
    #[TestWith(['8.1', 6])]
    public function testBuiltinCallbackVersions(string $version, int $expected): void
    {
        $project = new Project([
            'src/Calls.php' => <<<'CODE'
                <?php
                array_map('htmlspecialchars', array('x'), array(3), array('UTF-8'), array(true));
                array_map('nl2br', array('x'), array(true));
                array_map('array_is_list', array(array(1)));
                array_map('base64_decode', array('YQ=='), array(true));
                array_filter(array(1), 'is_iterable');
                array_filter(array(1), 'is_countable');
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, $expected, 'src/Calls.php '.self::UNUSED), self::issues($project, $version));
    }

    public function testBuiltinTemplatesAgainstPhpStanLevelSix(): void
    {
        // Mago 1.74 built-ins by PHPStan identifier for raw parameters, returns and properties.
        $reported = [
            'AppendIterator',
            'ArrayAccess',
            'ArrayIterator',
            'ArrayObject',
            'CachingIterator',
            'CallbackFilterIterator',
            'DOMNodeList',
            'Fiber',
            'FilterIterator',
            'InfiniteIterator',
            'IteratorIterator',
            'LimitIterator',
            'NoRewindIterator',
            'OuterIterator',
            'RecursiveArrayIterator',
            'RecursiveCallbackFilterIterator',
            'RecursiveIterator',
            'RecursiveIteratorIterator',
            'ReflectionAttribute',
            'ReflectionClass',
            'ReflectionEnum',
            'RegexIterator',
            'SeekableIterator',
            'SplDoublyLinkedList',
            'SplFixedArray',
            'SplHeap',
            'SplMaxHeap',
            'SplMinHeap',
            'SplObjectStorage',
            'SplPriorityQueue',
            'SplQueue',
            'SplStack',
            'WeakMap',
            'WeakReference',
        ];
        $skipped = [
            // No missingType.generics (Traversable has missingType.iterableValue).
            'Generator',
            'Iterator',
            'IteratorAggregate',
            'Traversable',
            'DOMNamedNodeMap',
            'Dom\NodeList',
            'MongoDB\BSON\Document',
            'MongoDB\BSON\Iterator',
            'MongoDB\BSON\PackedArray',
            'MongoDB\Driver\Cursor',
            'MongoDB\Driver\CursorInterface',
            'ParentIterator',
            'PDOStatement',
            'RdKafka\Metadata\Collection',
            'RecursiveCachingIterator',
            'RecursiveFilterIterator',
            'RecursiveRegexIterator',
            'RecursiveTreeIterator',
            'ReflectionClassConstant',
            'ReflectionFiber',
            'ReflectionMethod',
            'ReflectionObject',
            'ReflectionProperty',
            'SensitiveParameterValue',
        ];

        $files = $expected = [];
        foreach ([...$reported, ...$skipped] as $index => $name) {
            $path = 'src/Type'.$index.'.php';
            $files[$path] = sprintf('<?php interface Contract%d { public function take(\%s $item): \%s; } class Store%d { public \%s $items; }', $index, $name, $name, $index, $name);
            if (in_array($name, $reported, true)) {
                array_push($expected, ...array_fill(0, 3, $path.' '.self::GENERICS));
            }
        }

        self::assertEqualsCanonicalizing($expected, self::issues(new Project($files, self::PRESETS)));
    }

    #[TestWith(['5.2', 0])]
    #[TestWith(['5.3', 3])]
    #[TestWith(['5.4', 4])]
    #[TestWith(['7.3', 4])]
    #[TestWith(['7.4', 5])]
    #[TestWith(['8.0', 7])]
    #[TestWith(['8.1', 9])]
    public function testBuiltinTemplatesRequireTheClassOnTheTarget(string $version, int $expected): void
    {
        $project = new Project([
            'src/Types.php' => <<<'CODE'
                <?php
                function take(ArrayObject $items, RegexIterator $regex, ReflectionClass $class, CallbackFilterIterator $filter) {}
                function later(WeakReference $ref, WeakMap $map, ReflectionAttribute $attribute, Fiber $fiber, ReflectionEnum $enum) {}
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, $expected, 'src/Types.php '.self::GENERICS), self::issues($project, $version));
    }

    public function testRawBuiltinTypesInFunctionSignatures(): void
    {
        $project = new Project([
            'src/Functions.php' => <<<'CODE'
                <?php
                namespace App;
                use ArrayObject as Collection;
                function convert(Collection $items, \ArrayIterator $iterator): \SplObjectStorage { return new \SplObjectStorage(); }
                CODE,
        ], self::PRESETS);

        self::assertEqualsCanonicalizing(
            [
                'Parameter $items uses ArrayObject without specifying K, V.',
                'Parameter $iterator uses ArrayIterator without specifying K, V.',
                'Return type uses SplObjectStorage without specifying O, V.',
            ],
            self::messages($project, self::GENERICS, 'analyze'),
        );
    }

    public function testBuiltinArgumentsCanComeFromInheritedDocumentation(): void
    {
        $project = new Project([
            'src/Typed.php' => <<<'CODE'
                <?php
                namespace App;
                /** @extends \ArrayObject<int, string> */
                class Names extends \ArrayObject {}
                /** @implements \ArrayAccess<int, string> */
                abstract class Entries implements \ArrayAccess {}
                interface Reader {
                    /**
                     * @param \ArrayIterator<int, string> $items
                     * @return \SplObjectStorage<object, string>
                     */
                    public function read(\ArrayIterator $items): \SplObjectStorage;
                }
                abstract class Implementation implements Reader {
                    /** @var \ArrayObject<int, string> */
                    public \ArrayObject $items;
                    abstract public function read(\ArrayIterator $items): \SplObjectStorage;
                }
                function take(Names $names, Entries $entries): void {}
                /**
                 * @param \ReflectionClass<object> $class
                 * @param \ReflectionEnum<\UnitEnum> $enum
                 */
                function inspect(\ReflectionClass $class, \ReflectionEnum $enum): void {}
                CODE,
        ], self::PRESETS);

        self::assertSame([], self::issues($project));
    }

    public function testEffectiveTypesAndRequiredTemplatesAcrossFiles(): void
    {
        $project = new Project([
            'src/Types.php' => <<<'CODE'
                <?php
                namespace Types;
                /** @template T */
                interface Box {}
                /** @template T = int */
                class Defaulted {}
                /** @implements Box<int> */
                class IntBox implements Box {}
                /** @extends Box<int> */
                interface Integers extends Box {}
                interface Reader {
                    /**
                     * @param Box<int> $input
                     * @return Box<int>
                     */
                    public function read(Box $input): Box;
                }
                CODE,
            'src/Raw.php' => <<<'CODE'
                <?php
                use Types\Box as Container;
                class Raw {
                    public Container $items;
                    public function __construct(public Container $promoted) {}
                    public function read(?Container $box): Container { return $this->items; }
                }
                function take(Container $box): void {}
                CODE,
            'src/Typed.php' => <<<'CODE'
                <?php
                use Types\Box;
                class Typed implements Types\Reader {
                    /** @var Box<int> */
                    public Box $items;
                    public function read(Box $input): Box { return $input; }
                }
                function typed(Types\IntBox $box, Types\Integers $numbers, Types\Defaulted $d): void {}
                /** @param Box<string> $box */
                function consume(Box $box): void {}
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 5, 'src/Raw.php '.self::GENERICS), self::issues($project));
    }

    public function testGenericDependenciesAndInheritedSignatures(): void
    {
        $project = new Project(
            [
                'lib/Store.php' => <<<'CODE'
                    <?php
                    namespace Library;
                    /**
                     * @template K
                     * @template V = string
                     */
                    interface Collection {}
                    /** @template T */
                    abstract class Store {
                        /**
                         * @param Collection<int, T> $items
                         * @return Collection<int, T>
                         */
                        abstract public function save(Collection $items): Collection;
                    }
                    CODE,
                'src/Store.php' => <<<'CODE'
                    <?php
                    use Library\Collection;
                    /** @extends Library\Store<string> */
                    final class Store extends Library\Store {
                        public function save(Collection $items): Collection { return $items; }
                    }
                    CODE,
                'src/Doc.php' => <<<'CODE'
                    <?php
                    /** @param Library\Collection $items */
                    function doc($items): void {}
                    CODE,
                'src/Native.php' => <<<'CODE'
                    <?php
                    function consume(Library\Collection $items): void {}
                    CODE,
            ],
            self::PRESETS,
            'includes = ["lib"]',
        );

        self::assertSame(['src/Doc.php '.self::GENERICS, 'src/Native.php '.self::GENERICS], self::issues($project));
    }

    public function testRawTypesAreReportedOncePerTypeAndPosition(): void
    {
        $project = new Project([
            'src/Types.php' => <<<'CODE'
                <?php
                /** @template T */
                interface Box {}
                /** @template T */
                class Wrapper {}
                CODE,
            'src/Parameters.php' => <<<'CODE'
                <?php
                /**
                 * @param Countable&Box $both
                 * @param list<Box> $items
                 * @param Wrapper<Box> $nested
                 */
                function consume($both, $items, $nested): void {}
                CODE,
            'src/Returns.php' => <<<'CODE'
                <?php
                interface Factory {
                    /** @return array{a: Box, b: Box, c: Wrapper} */
                    public function create(): array;
                }
                CODE,
            'src/Property.php' => <<<'CODE'
                <?php
                class Store {
                    /** @var callable(Box): Box */
                    public $callback;
                }
                CODE,
            'src/Typed.php' => <<<'CODE'
                <?php
                /**
                 * @param Countable&Box<int> $both
                 * @param list<Box<int>> $items
                 * @param Wrapper<Box<string>> $nested
                 */
                function typed($both, $items, $nested): void {}
                class Typed {
                    /** @var callable(Box<int>): Box<string> */
                    public $callback;
                }
                CODE,
        ], self::PRESETS);

        self::assertSame(
            [
                ...array_fill(0, 3, 'src/Parameters.php '.self::GENERICS),
                'src/Property.php '.self::GENERICS,
                ...array_fill(0, 2, 'src/Returns.php '.self::GENERICS),
            ],
            self::issues($project),
        );
    }

    public function testReceiverTypesKeepTheirArgumentsWithoutHidingRawChildren(): void
    {
        $project = new Project([
            'src/Box.php' => <<<'CODE'
                <?php
                /** @template T */
                interface Wrapper {}
                /** @template U */
                interface Related {}
                /** @template T */
                abstract class Box {
                    /** @var Wrapper<$this> */
                    public Wrapper $wrapped;
                    /** @param Wrapper<$this> $input */
                    abstract public function accept(Wrapper $input): void;
                    /** @return Wrapper<$this> */
                    abstract public function wrap(): Wrapper;
                    /** @return Wrapper<list<static>> */
                    abstract public function batch(): Wrapper;
                    abstract public function fluent(): static;

                    /** @return Wrapper<$this&Related> */
                    abstract public function intersect(): Wrapper;
                    /** @return Wrapper<static<Related>> */
                    abstract public function nested(): Wrapper;
                    /** @param Wrapper<Box> $raw */
                    abstract public function consume(Wrapper $raw): void;
                }
                CODE,
        ], self::PRESETS);

        self::assertEqualsCanonicalizing(
            [
                'Return type uses Related without specifying U.',
                'Return type uses Related without specifying U.',
                'Parameter $raw uses Box without specifying T.',
            ],
            self::messages($project, self::GENERICS, 'analyze'),
        );
    }

    public function testEveryAlternativeMustBeCaughtByAnEarlierClauseOfTheSameTry(): void
    {
        $project = new Project([
            'src/Failure.php' => <<<'CODE'
                <?php
                namespace App;
                interface Retryable {}
                interface Unresolved extends Unknown {}
                class Failure extends \RuntimeException implements Retryable {}
                CODE,
            'src/Dead.php' => <<<'CODE'
                <?php
                namespace App;
                use RuntimeException as ParentFailure;
                try { work(); } catch (\Throwable) {} catch (Failure) {}
                try { work(); } catch (ParentFailure|\LogicException) {} catch (Failure $e) {}
                try { work(); } catch (ParentFailure) {} catch (\LogicException) {} catch (Failure|\InvalidArgumentException) {}
                try { work(); } catch (Failure) {} catch (Failure) {}
                try { work(); } catch (\Throwable) {} catch (Retryable) {}
                try { work(); } catch (\Throwable) {} catch (Retryable|\LogicException) {}
                CODE,
            'src/Live.php' => <<<'CODE'
                <?php
                namespace App;
                try { work(); } catch (Failure) {} catch (\Throwable) {}
                try { work(); } catch (\RuntimeException) {} catch (Failure|\LogicException) {}
                try { work(); } catch (\Throwable) {} catch (Unknown|Failure) {}
                try { work(); } catch (\Throwable) {} catch (Unknown) {}
                try { work(); } catch (\Throwable) {} catch (Unresolved|Failure) {}
                try { work(); } catch (\Exception) {} catch (Retryable) {}
                try { work(); } catch (\Exception|Failure) {}
                try { work(); } catch (\Throwable) {
                    try { work(); } catch (Failure) {}
                }
                try { work(); } catch (Failure) {}
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 6, 'src/Dead.php '.self::CATCH), self::issues($project));
    }

    #[TestWith(['7.2', 0])]
    #[TestWith(['7.3', 4])]
    public function testCompileErrorCoversParseErrorFromPhp73(string $version, int $covered): void
    {
        $project = new Project([
            'src/Changed.php' => <<<'CODE'
                <?php
                namespace App;
                use CompileError as Compilation;
                class Failure extends \ParseError {}
                try { work(); } catch (Compilation $e) {} catch (\ParseError $e) {}
                try { work(); } catch (\CompileError $e) {} catch (Failure $e) {}
                try { work(); } catch (Compilation|\LogicException $e) {} catch (\ParseError|\InvalidArgumentException $e) {}
                try { work(); } catch (\Throwable $e) {} catch (Compilation|\Exception $e) {}
                CODE,
            'src/Stable.php' => <<<'CODE'
                <?php
                try { work(); } catch (Error $e) {} catch (ParseError $e) {}
                try { work(); } catch (CompileError|LogicException $e) {} catch (InvalidArgumentException $e) {}
                CODE,
            'src/Live.php' => <<<'CODE'
                <?php
                try { work(); } catch (ParseError $e) {} catch (CompileError $e) {}
                CODE,
        ], self::PRESETS);

        self::assertSame(
            [
                ...array_fill(0, $covered, 'src/Changed.php '.self::CATCH),
                ...array_fill(0, 2, 'src/Stable.php '.self::CATCH),
            ],
            self::issues($project, $version),
        );
    }

    #[TestWith(['5.6', 0])]
    #[TestWith(['7.0', 1])]
    #[TestWith(['7.1', 2])]
    #[TestWith(['7.3', 3])]
    #[TestWith(['8.0', 4])]
    public function testUnavailableBuiltinCatchAlternativesAreSkipped(string $version, int $covered): void
    {
        $project = new Project([
            'src/Errors.php' => <<<'CODE'
                <?php
                try { work(); } catch (Error $e) {} catch (ParseError $e) {}
                try { work(); } catch (TypeError $e) {} catch (ArgumentCountError $e) {}
                try { work(); } catch (Exception $e) {} catch (JsonException $e) {}
                try { work(); } catch (Error $e) {} catch (ValueError $e) {}
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, $covered, 'src/Errors.php '.self::CATCH), self::issues($project, $version));
    }

    public function testProjectClassesDoNotAcquireBuiltinBehaviorOnOlderTargets(): void
    {
        $project = new Project([
            'src/Types.php' => <<<'CODE'
                <?php
                interface Throwable {}
                interface Stringable {}
                interface Retryable {}
                class Failure extends RuntimeException implements Retryable {}
                class DateTimeImmutable {
                    public function __construct($text) {}
                }
                CODE,
            'src/Live.php' => <<<'CODE'
                <?php
                namespace App;
                use Throwable as Problem;
                use DateTimeImmutable as Date;
                try { throw new \Failure(); } catch (Problem $e) {} catch (\Retryable $e) {}
                try { throw new \Failure(); } catch (\Throwable $e) {} catch (\Failure $e) {}
                try { throw new \Failure(); } catch (\Stringable $e) {} catch (\Exception $e) {}
                new Date('this is not a date');
                CODE,
            'src/Dead.php' => <<<'CODE'
                <?php
                try { throw new Failure(); } catch (Exception $e) {} catch (Failure $e) {}
                new DateTime('2025-17-90');
                CODE,
        ], self::PRESETS);

        self::assertSame(['src/Dead.php '.self::CATCH, 'src/Dead.php '.self::DATE], self::issues($project, '5.4'));
    }

    /** @param list<string> $expected */
    #[TestWith(['5.1', []])]
    #[TestWith(['5.2', [self::DATE]])]
    #[TestWith(['5.5', [self::DATE, self::DATE]])]
    #[TestWith(['5.6', [self::DATE, self::DATE]])]
    #[TestWith(['7.0', [self::CATCH, self::DATE, self::DATE]])]
    public function testBuiltinClassMetadataCanPredateTargetAvailability(string $version, array $expected): void
    {
        $project = new Project([
            'src/Calls.php' => <<<'CODE'
                <?php
                interface Retryable {}
                class Failure extends Exception implements Retryable {}
                try { throw new Failure(); } catch (Throwable $e) {} catch (Retryable $e) {}
                new DateTime('2025-17-90');
                new DateTimeImmutable('2025-17-90');
                CODE,
        ], self::PRESETS);

        self::assertSame(array_map(static fn (string $code): string => 'src/Calls.php '.$code, $expected), self::issues($project, $version));
    }

    public function testOnlyCertainDateParseErrorsCount(): void
    {
        $project = new Project([
            'src/Bad.php' => <<<'CODE'
                <?php
                namespace App;
                use DateTimeImmutable as Date;
                new Date('2025-17-90');
                new \DateTime(timezone: null, datetime: '2025-' . '17-90');
                new \DateTimeImmutable('2025-01-01 77:88:99');
                new Date('this is not a date');
                new \DateTime(datetime: 'this is ' . 'not a date');
                new Date('2025-01-01 UnknownZone');
                new Date('2025-17-90 Europe/Unknown');
                new Date(' 2025-01-01 99:00:00 Europe/Unknown');
                new \DateTime('March 4 12:34:56 UnknownZone');
                new Date('2025-04-05 24:00 UnknownZone');
                function invalid(bool $flag): void {
                    new Date($flag ? 'this is not a date' : '2025-17-90');
                }
                CODE,
            'src/Good.php' => <<<'CODE'
                <?php
                namespace App;
                class DateTime {}
                function dates(string $text, bool $flag): void {
                    new DateTime('2025-17-90');
                    new \DateTime();
                    new \DateTime('');
                    new \DateTimeImmutable('2025-02-30');
                    new \DateTime('2025-01-01T18:00:00');
                    new \DateTime($text);
                    new \DateTimeImmutable('2025-' . $text);
                    new \DateTimeImmutable('next Monday');
                    new \DateTimeImmutable('2025-01-01 Europe/Unknown');
                    new \DateTimeImmutable('2025-04-05 24:00 Europe/Unknown');
                    new \DateTime(datetime: '2025-02-30 Europe/Unknown');
                    new \DateTime($flag ? '2025-17-90' : '2025-04-05 24:00 Europe/Unknown');
                    new \DateTime('Europe/Unknown');
                    new \DateTimeImmutable(' 2025-01-01 Europe/Unknown');
                    new \DateTime(datetime: 'March 4 12:34:56 Europe/Unknown');
                    new \DateTimeImmutable('  America/Argentina/' . 'Unknown 12:34:56');
                    new \DateTime($flag ? '2025-17-90' : ' 2025-01-01 Europe/Unknown');
                    new \DateTime('now Europe/Vilnius');
                    new \DateTimeZone('2025-17-90');
                    new \DateInterval('2025-17-90');
                }
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 11, 'src/Bad.php '.self::DATE), self::issues($project));
    }

    public function testCertainArgumentFailuresAndTheirBoundaries(): void
    {
        $project = new Project([
            'src/Bad.php' => <<<'CODE'
                <?php
                namespace App;
                use function explode as splitText;
                function bad(string $value): void {
                    splitText(string: $value, separator: '');
                    chunk_split($value, 0);
                    \chunk_split(length: -1, string: $value);
                    random_int(max: 1, min: 10);
                    random_bytes(0);
                }
                CODE,
            'src/Good.php' => <<<'CODE'
                <?php
                namespace Other;
                function explode(string $a, string $b): void {}
                function good(string $value, int $max): void {
                    explode('', $value);
                    \explode('0', $value);
                    \explode($value, '');
                    chunk_split($value);
                    chunk_split($value, 1);
                    random_int(1, 1);
                    random_int(2, $max);
                    random_bytes(1);
                    str_split($value, 0);
                }
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 5, 'src/Bad.php '.self::ARGUMENT), self::issues($project));
    }

    public function testOnlyRandomFunctionsAlreadyThrowOnPhpSeven(): void
    {
        $project = new Project([
            'src/Old.php' => <<<'CODE'
                <?php
                explode('', 'abc');
                chunk_split('abc', 0);
                random_int(10, 1);
                random_bytes(0);
                random_int(1, 1);
                random_bytes(1);
                CODE,
        ], self::PRESETS);

        self::assertEqualsCanonicalizing(
            [
                'random_int() throws Error because the minimum exceeds the maximum.',
                'random_bytes() throws Error because the length is less than one.',
            ],
            self::messages($project, self::ARGUMENT, '--allow-unsupported-php-version', '--php-version', '7.4', 'analyze'),
        );
        self::assertEqualsCanonicalizing(
            [
                'explode() throws ValueError because the separator is empty.',
                'chunk_split() throws ValueError because the length is less than one.',
                'random_int() throws ValueError because the minimum exceeds the maximum.',
                'random_bytes() throws ValueError because the length is less than one.',
            ],
            self::messages($project, self::ARGUMENT, 'analyze'),
        );
    }

    /** @return list<string> */
    private static function messages(Project $project, string $code, string ...$command): array
    {
        $output = implode('', $project->mago(...[...$command, '--reporting-format', 'emacs']));
        preg_match_all('~ - '.preg_quote($code, '~').': (.*)$~m', $output, $matches);

        return $matches[1];
    }

    /** @return list<string> */
    private static function issues(Project $project, ?string $version = null): array
    {
        $issues = null === $version ? $project->issues('analyze') : $project->issues('--allow-unsupported-php-version', '--php-version', $version, 'analyze');

        return array_values(array_filter($issues, static fn (string $issue): bool => str_contains($issue, ' symfony-')));
    }
}
