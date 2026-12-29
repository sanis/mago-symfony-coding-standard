# Invalid date text

Written by `composer docs` from `map/static-checks.php`.

Enable `symfony-dates/invalid-date` with the [static checks preset](../../README.md#optional-static-checks)
or add this plugin to your analyzer configuration.

```toml
[analyzer]
plugins = ["symfony-dates"]
```

`new DateTimeImmutable('2025-17-90')` fails to construct a date. The same
check applies to [`new DateTime`](https://phpstan.org/error-identifiers/new.dateTime).
PHP normalizes some dates such as `2025-02-30` with only a warning, so
they are left alone.

The worker uses [`date_parse`](https://www.php.net/manual/en/function.date-parse.php)
and reports only parse errors in constant `YYYY-MM-DD` strings, optionally
followed by a space or `T` and `HH:MM` or `HH:MM:SS`. It skips relative
dates, time zones, other formats, unpacked calls and uncertain values.
It does not check `DateTimeZone`, `DateInterval` or factory methods.

See also PHPStan’s [`new.dateTimeImmutable`](https://phpstan.org/error-identifiers/new.dateTimeImmutable).
