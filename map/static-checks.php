<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Analysis\CoveredCatch;
use Sanis\MagoSymfony\Analysis\InvalidArgument;
use Sanis\MagoSymfony\Analysis\InvalidDate;
use Sanis\MagoSymfony\Analysis\InvalidRegex;
use Sanis\MagoSymfony\Analysis\MissingGenerics;
use Sanis\MagoSymfony\Analysis\UnusedResult;

// Analyzer plugin identifier => issue code, PHPStan reference and usage notes.
return [
    'symfony-regex' => [InvalidRegex::CODE, 'regexp.pattern', <<<'MD'
        `preg_match('/[/u', $value)` has an unclosed character class. To match a
        literal opening bracket, write `preg_match('/\[/u', $value)`.

        The check uses the constant string Mago inferred, including concatenations.
        It checks `preg_match`, `preg_match_all`, `preg_grep` and `preg_split`,
        each known pattern in `preg_replace`, `preg_filter` and `preg_replace_callback`,
        and the keys of `preg_replace_callback_array`. For example, the second
        pattern here is invalid even when the first is unknown.

        ```php
        preg_replace([$dynamic, '/(/'], '', $value);
        ```

        The worker compiles each pattern with [`preg_grep`](https://www.php.net/manual/en/function.preg-grep.php)
        and an empty array, so it never runs a match. The worker's PHP and PCRE
        versions determine which syntax is valid. A different target runtime can
        accept different modifiers. For a choice of constant patterns, including
        a choice within an array entry, every alternative must fail to compile.
        A mix of valid and invalid patterns at the same position is skipped.
        Only lists have numbered entries in diagnostics. The check skips unpacked
        calls and unknown patterns. It cannot detect match-time errors.
        MD],
    'symfony-functions' => [UnusedResult::CODE, 'function.resultUnused', <<<'MD'
        `array_map('trim', $lines);` leaves `$lines` unchanged. To keep the result,
        write `$lines = array_map('trim', $lines);`. A callback can also do useful
        work, so `array_map('var_dump', $lines);` is left alone.

        Mago's own `unused-statement` already covers calls like `strlen($value);`.
        This check covers the following cases.

        - `str_replace` and `str_ireplace` are checked only without the by-reference
          replacement count.
        - `array_map`, `array_filter`, `array_reduce`, `array_any`, `array_all`,
          `array_find` and `array_find_key` are checked when the callback is a
          known side-effect-free built-in of the right arity or a simple closure.
        - The check also covers `array_filter($lines)` and `array_map(null, $lines)`
          even on older targets. An explicit `null` callback for
          [`array_filter`](https://www.php.net/manual/en/function.array-filter.php)
          requires PHP 8 or later.

        Only direct calls standing alone are checked. Grouping parentheses around
        the call or callback are allowed. Built-ins must exist on the target
        PHP version. For example, a project can define its own
        `str_contains` on PHP 7.4, so that callback is skipped there.

        The callback list covers constant names like `'trim'` and `'\trim'` and
        first-class callables like `trim( ... )` on PHP 8.1 and later.
        A [leading backslash](https://github.com/php/php-src/blob/PHP-5.3/Zend/zend_API.c#L2310-L2317)
        in a callback string requires PHP 5.3.

        For built-ins, the check accounts for optional and variadic parameters.
        For example, `array_map('trim', ['!x!'], ['!']);` discards the trimmed strings.
        Two-argument [`ucwords`](https://durak.org/sean/pubs/software/php-7.4.3/function.ucwords.html)
        requires PHP 5.4.32 on the 5.4 branch or PHP 5.5.16 and later.

        The check uses Mago's purity and parameter data for selected built-ins
        such as `htmlspecialchars`, `array_slice` and `abs`. It skips `sprintf`,
        methods, unknown callbacks and calls with unpacked arguments.
        It skips `array_filter` with an explicit mode and a non-null callback.
        Pure built-ins outside the list are skipped too.

        The check follows template bounds when checking array values. It skips
        calls where a known object could trigger `__toString()` through parameter
        conversion or comparison by `min`, `max` or a loose `array_keys` search.
        An untyped array or one with mixed values can hide an object whose
        `__toString()` has side effects, so the check may still report the call.

        Inline callbacks can be closures with a single `return` statement
        (PHP 5.3+) or arrow functions (PHP 7.4+). For example,
        `array_map(static fn (string $s) => trim($s), $lines);` discards the result.
        The check accepts simple expressions on parameters and captured values.
        It skips uncertain operations, property and offset access, references,
        and division or modulo without a known nonzero integer divisor.
        Inside a closure, `min` and `max` need at least two arguments, all
        integers or floats. The check skips closures with defaulted parameters.
        It also skips closures whose bodies use named arguments or search
        with `array_keys`, even in strict mode. For `array_reduce`, it skips
        closures that could return an object as the next carry.
        MD],
    'symfony-generics' => [MissingGenerics::CODE, 'missingType.generics', <<<'MD'
        A bare `Collection` leaves its key and value types unspecified. Give the
        type arguments in the PHPDoc for the parameter, return value or property.

        ```php
        /**
         * @template K
         * @template V
         */
        interface Collection {}

        /** @param Collection<int, string> $items */
        function consume(Collection $items): void {}
        ```

        The check uses Mago's effective types, including inherited PHPDoc.
        You can omit a template argument with a default except for
        `ReflectionClass` and `ReflectionEnum`. Like PHPStan, the check requires
        explicit arguments for both even though Mago supplies defaults.

        A concrete type that supplies arguments through `@extends` or
        `@implements` needs no further arguments unless it declares required
        templates of its own. Include dependencies in `[source].includes` so
        Mago can read their templates.

        The check follows unions, intersections and nested types such as
        `list<Collection>` and `Countable&Collection`. It reports each missing
        argument list once per generic type and parameter, return type or property.
        Receiver types such as `$this` and `static` carry their type arguments.
        In a generic `Box`, `Wrapper<$this>` therefore needs no further arguments,
        while `Wrapper<Box>` leaves the arguments of `Box` unspecified. The
        check still visits parameters and intersections of receiver types.

        For functions and methods, the check skips types declared in
        `@param-out` and `@param-closure-this`. For properties, it checks the
        property type but skips the type of an explicit `set` hook parameter.
        It skips unresolved types and anonymous declarations.

        Selected built-ins also need arguments, for example
        `ArrayObject<int, string>`, `ArrayIterator<int, string>` and
        `SplObjectStorage<object, string>`.

        The check covers built-ins from PHP 5.3 onwards when available on the
        target version. It skips `Iterator`, `IteratorAggregate`, `Traversable`,
        `Generator` and classes from separately installed extensions.
        Mago checks the length and bounds of supplied argument lists.
        MD],
    'symfony-catches' => [CoveredCatch::CODE, 'catch.alreadyCaught', <<<'MD'
        PHP enters the first matching `catch`. In this example `Throwable`
        already handles every `RuntimeException`. Put the more specific clause
        first if it needs different handling.

        ```php
        try {
            run();
        } catch (Throwable $e) {
            report($e);
        } catch (RuntimeException $e) {
            recover($e);
        }
        ```

        Mago supplies the class and interface hierarchy. The check reports a
        clause only if earlier catches of the same `try` cover every alternative.
        On PHP 7 and later, the built-in `Throwable` covers even a marker
        interface because every thrown object must implement `Throwable`.
        The check skips unknown types, incomplete hierarchies and built-ins
        that Mago marks as unavailable on the target PHP version. Mago can
        also include newer parents on older targets. For example,
        [`ParseError`](https://www.php.net/manual/en/class.parseerror.php)
        extends `CompileError` only from PHP 7.3 onwards. On PHP 7.0 through
        7.2, `Error` still covers `ParseError`. The check skips ambiguous
        matches involving `Throwable` before PHP 7 or `Stringable` before PHP 8.
        It does not try to infer what the body can throw.

        The check misses some unreachable clauses. For example, it does not
        report `catch (Throwable)` after `catch (Exception|Error)`. It also
        misses a catch for a marker interface after `catch (Stringable)` on
        PHP 8 when the marker interface itself does not extend `Stringable`.

        Mago's own `dead-catch` overlaps with this check when both `check-throws`
        and `check-dead-catch` are enabled in the analyzer.
        MD],
    'symfony-dates' => [InvalidDate::CODE, 'new.dateTimeImmutable', <<<'MD'
        `new DateTimeImmutable('2025-17-90')` fails to construct a date. The same
        check applies to [`new DateTime`](https://phpstan.org/error-identifiers/new.dateTime).
        PHP normalizes some dates such as `2025-02-30` with only a warning, so
        they are left alone.

        The check requires the built-in `DateTime` on PHP 5.2 or later or
        `DateTimeImmutable` on PHP 5.5 or later. The worker tries the constant
        text with its own `DateTimeImmutable`, including relative dates and text
        such as `'this is not a date'`. Installed time zone data can differ.
        If the only error is an unknown `Area/City` time zone, the check stays
        silent when replacing that zone with `UTC` clears the error, even if
        normalization warnings remain. It skips unpacked calls and values with
        an unknown or accepted alternative. It does not check `DateTimeZone`,
        `DateInterval` or factory methods.
        MD],
    'symfony-arguments' => [InvalidArgument::CODE, 'argument.type', <<<'MD'
        For a PHP 8 target, `explode('', $value)` throws `ValueError` even if
        `$value` is unknown. Choose a nonempty separator.

        The check compares constant argument values with these conditions from
        the PHP manual. It never executes the functions.

        | Function | Condition that throws `ValueError` on PHP 8 |
        | --- | --- |
        | [`explode`](https://www.php.net/manual/en/function.explode.php) | `separator` is the empty string |
        | [`chunk_split`](https://www.php.net/manual/en/function.chunk-split.php) | `length` is less than 1 |
        | [`random_bytes`](https://www.php.net/manual/en/function.random-bytes.php) | `length` is less than 1 |
        | [`random_int`](https://www.php.net/manual/en/function.random-int.php) | `min` exceeds `max` |

        On PHP 7, `random_bytes` and `random_int` already throw `Error` under
        these conditions. The check skips `explode` and `chunk_split` on PHP 7
        because they can return `false` instead.

        Other functions are outside this list. Mago 1.74.0 already reports
        `str_split($value, 0)` and `array_chunk($items, 0)`. This plugin skips
        unpacked calls, ranges and values that need coercion.
        MD],
];
