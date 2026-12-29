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

See also PHPStan’s [`function.resultUnused`](https://phpstan.org/error-identifiers/function.resultUnused).
