# Unused function result

Written by `composer docs` from `map/static-checks.php`.

Enable `symfony-functions/unused-result` with the [static checks preset](../../README.md#optional-static-checks)
or add this plugin to your analyzer configuration.

```toml
[analyzer]
plugins = ["symfony-functions"]
```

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

Only direct calls standing alone are checked. Grouping parentheses around
the call or callback are allowed. Both functions must be built-ins on
the target PHP version. For example, a project can define its own
`str_contains` on PHP 7.4, so that callback is skipped there.

The callback list covers constant names like `'trim'` and `'\trim'` and
first-class callables like `trim( ... )` on PHP 8.1 and later.
It accounts for optional and variadic parameters.
For example, `array_map('trim', ['!x!'], ['!']);` discards the trimmed strings.
Closures, methods, unknown callbacks, unpacked arguments and explicit filter
modes with a callback are skipped. Functions used to trigger a warning or
exception, such as `json_decode` with `JSON_THROW_ON_ERROR`, are outside the list.

See also PHPStan’s [`function.resultUnused`](https://phpstan.org/error-identifiers/function.resultUnused).
