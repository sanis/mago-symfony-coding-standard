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
                    array_map('trim', $lines, $lines);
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

    public function testEveryAlternativeMustBeCaughtByAnEarlierClauseOfTheSameTry(): void
    {
        $project = new Project([
            'src/Failure.php' => <<<'CODE'
                <?php
                namespace App;
                class Failure extends \RuntimeException {}
                CODE,
            'src/Dead.php' => <<<'CODE'
                <?php
                namespace App;
                use RuntimeException as ParentFailure;
                try { work(); } catch (\Throwable) {} catch (Failure) {}
                try { work(); } catch (ParentFailure|\LogicException) {} catch (Failure $e) {}
                try { work(); } catch (ParentFailure) {} catch (\LogicException) {} catch (Failure|\InvalidArgumentException) {}
                try { work(); } catch (Failure) {} catch (Failure) {}
                CODE,
            'src/Live.php' => <<<'CODE'
                <?php
                namespace App;
                try { work(); } catch (Failure) {} catch (\Throwable) {}
                try { work(); } catch (\RuntimeException) {} catch (Failure|\LogicException) {}
                try { work(); } catch (\Throwable) {} catch (Unknown|Failure) {}
                try { work(); } catch (\Throwable) {} catch (Unknown) {}
                try { work(); } catch (\Exception|Failure) {}
                try { work(); } catch (\Throwable) {
                    try { work(); } catch (Failure) {}
                }
                try { work(); } catch (Failure) {}
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 4, 'src/Dead.php '.self::CATCH), self::issues($project));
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
                CODE,
            'src/Good.php' => <<<'CODE'
                <?php
                namespace App;
                class DateTime {}
                function dates(string $text): void {
                    new DateTime('2025-17-90');
                    new \DateTime();
                    new \DateTimeImmutable('2025-02-30');
                    new \DateTime('2025-01-01T18:00:00');
                    new \DateTime($text);
                    new \DateTimeImmutable('2025-' . $text);
                    new \DateTimeImmutable('next Monday');
                    new \DateTimeImmutable('2025-01-01 Europe/Unknown');
                    new \DateTimeZone('2025-17-90');
                    new \DateInterval('2025-17-90');
                }
                CODE,
        ], self::PRESETS);

        self::assertSame(array_fill(0, 3, 'src/Bad.php '.self::DATE), self::issues($project));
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

    public function testOlderTargetsCanReturnFalseInsteadOfThrowing(): void
    {
        $project = new Project(['src/Old.php' => "<?php explode('', 'abc'); chunk_split('abc', 0);"], self::PRESETS);

        self::assertSame([], array_filter($project->issues('--allow-unsupported-php-version', '--php-version', '7.4', 'analyze'), static fn (string $issue): bool => str_contains($issue, self::ARGUMENT)));
    }

    /** @return list<string> */
    private static function issues(Project $project): array
    {
        return array_values(array_filter($project->issues('analyze'), static fn (string $issue): bool => str_contains($issue, ' symfony-')));
    }
}
