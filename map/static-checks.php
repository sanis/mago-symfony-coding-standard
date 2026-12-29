<?php

declare(strict_types=1);

// Analyzer plugin identifier => issue code, PHPStan reference and usage notes.
return [
    'symfony-regex' => ['invalid-pattern', 'regexp.pattern', <<<'MD'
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
        accept different modifiers. The check skips unpacked calls, alternative
        values and patterns with unknown parts. It cannot detect match-time errors.
        MD],
    'symfony-functions' => ['unused-result', 'function.resultUnused', <<<'MD'
        `array_map('trim', $lines);` leaves `$lines` unchanged. To keep the result,
        write `$lines = array_map('trim', $lines);`. A callback can also do useful
        work, so `array_map('var_dump', $lines);` is left alone.

        The list was selected by hand from the PHP manual's
        [array functions](https://www.php.net/manual/en/ref.array.php) and
        [string functions](https://www.php.net/manual/en/ref.strings.php),
        comparing sample calls with PHPStan and Mago 1.74.0. Mago's own
        `unused-statement` already covers calls like `strlen($value);`.

        - `str_replace` and `str_ireplace` are checked only without the by-reference
          replacement count.
        - `array_map`, `array_filter`, `array_reduce`, `array_any`, `array_all`,
          `array_find` and `array_find_key` are checked when no callback runs or
          the callback is a known side-effect-free built-in of the right arity.

        Only direct calls standing alone are checked. The callback list is deliberately
        short. It covers constant names and first-class callables like `trim(...)`.
        Closures, methods, unknown callbacks, unpacked arguments and explicit filter
        modes with a callback are skipped. Functions used to trigger a warning or
        exception, such as `json_decode` with `JSON_THROW_ON_ERROR`, are outside the list.
        MD],
    'symfony-generics' => ['missing-arguments', 'missingType.generics', <<<'MD'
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

        The check uses Mago's effective types, including inherited PHPDoc. A
        template with a default can be omitted. A concrete type that supplies
        arguments through `@extends` or `@implements` needs no further arguments
        unless it declares required templates of its own. Include dependencies
        in `[source].includes` so Mago can read their templates.

        The check covers top-level types, including members of a union, in named
        functions and class-like declarations. It skips PHP built-ins, unresolved
        types, anonymous declarations and types nested inside other types. It
        detects a missing argument list and leaves checks of a supplied list's
        length and bounds to Mago.
        MD],
    'symfony-catches' => ['already-caught', 'catch.alreadyCaught', <<<'MD'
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
        It skips a clause with an unknown type or incomplete hierarchy. It does
        not try to infer what the body can throw.

        Mago's own `dead-catch` overlaps with this check when both `check-throws`
        and `check-dead-catch` are enabled in the analyzer.
        MD],
    'symfony-dates' => ['invalid-date', 'new.dateTimeImmutable', <<<'MD'
        `new DateTimeImmutable('2025-17-90')` fails to construct a date. The same
        check applies to [`new DateTime`](https://phpstan.org/error-identifiers/new.dateTime).
        PHP normalizes some dates such as `2025-02-30` with only a warning, so
        they are left alone.

        The worker uses [`date_parse`](https://www.php.net/manual/en/function.date-parse.php)
        and reports only parse errors in constant `YYYY-MM-DD` strings, optionally
        followed by a space or `T` and `HH:MM` or `HH:MM:SS`. It skips relative
        dates, time zones, other formats, unpacked calls and uncertain values.
        It does not check `DateTimeZone`, `DateInterval` or factory methods.
        MD],
    'symfony-arguments' => ['invalid-argument', 'argument.type', <<<'MD'
        For a PHP 8 target, `explode('', $value)` throws `ValueError` even if
        `$value` is unknown. Choose a nonempty separator.

        The check compares constant argument values with these conditions from
        the PHP manual. It never executes the functions.

        | Function | Condition that throws `ValueError` |
        | --- | --- |
        | [`explode`](https://www.php.net/manual/en/function.explode.php) | `separator` is the empty string |
        | [`chunk_split`](https://www.php.net/manual/en/function.chunk-split.php) | `length` is less than 1 |
        | [`random_bytes`](https://www.php.net/manual/en/function.random-bytes.php) | `length` is less than 1 |
        | [`random_int`](https://www.php.net/manual/en/function.random-int.php) | `min` exceeds `max` |

        Other functions are outside this list. Mago 1.74.0 already reports
        `str_split($value, 0)` and `array_chunk($items, 0)`. This plugin skips
        unpacked calls, ranges, values that need coercion and targets below
        PHP 8, where `explode` and `chunk_split` can return `false` instead.
        MD],
];
