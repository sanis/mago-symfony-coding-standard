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
  `array_find` and `array_find_key` are checked when the callback is a
  known side-effect-free built-in of the right arity.
- The check also covers `array_filter($lines)` and `array_map(null, $lines)`
  even on older targets. An explicit `null` callback for
  [`array_filter`](https://www.php.net/manual/en/function.array-filter.php)
  requires PHP 8 or later.

Only direct calls standing alone are checked. Grouping parentheses around
the call or callback are allowed. The function and any callback must be
built-ins on the target PHP version. For example, a project can define its own
`str_contains` on PHP 7.4, so that callback is skipped there.

The callback list covers constant names like `'trim'` and `'\trim'` and
first-class callables like `trim( ... )` on PHP 8.1 and later.
A [leading backslash](https://github.com/php/php-src/blob/PHP-5.3/Zend/zend_API.c#L2310-L2317)
in a callback string requires PHP 5.3.

The check accounts for optional and variadic parameters.
For example, `array_map('trim', ['!x!'], ['!']);` discards the trimmed strings.
Two-argument [`ucwords`](https://durak.org/sean/pubs/software/php-7.4.3/function.ucwords.html)
requires PHP 5.4.32 on the 5.4 branch or PHP 5.5.16 and later.
Closures, methods, unknown callbacks, unpacked arguments and explicit filter
modes with a callback are skipped. Functions used to trigger a warning or
exception, such as `json_decode` with `JSON_THROW_ON_ERROR`, are outside the list.

See also PHPStan’s [`function.resultUnused`](https://phpstan.org/error-identifiers/function.resultUnused).
