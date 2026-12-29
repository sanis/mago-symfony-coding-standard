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

The check requires the built-in `DateTime` on PHP 5.2 or later or
`DateTimeImmutable` on PHP 5.5 or later. The worker tries the constant
text with its own `DateTimeImmutable`, including relative dates and text
such as `'this is not a date'`. Installed time zone data can differ.
If the only error is an unknown `Area/City` time zone, the check stays
silent when replacing that zone with `UTC` clears the error, even if
normalization warnings remain. It skips unpacked calls and values with
an unknown or accepted alternative. It does not check `DateTimeZone`,
`DateInterval` or factory methods.

See also PHPStan’s [`new.dateTimeImmutable`](https://phpstan.org/error-identifiers/new.dateTimeImmutable).
