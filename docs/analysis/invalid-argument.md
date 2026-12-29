# Invalid constant arguments

Written by `composer docs` from `map/static-checks.php`.

Enable `symfony-arguments/invalid-argument` with the [static checks preset](../../README.md#optional-static-checks)
or add this plugin to your analyzer configuration.

```toml
[analyzer]
plugins = ["symfony-arguments"]
```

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

See also PHPStan’s [`argument.type`](https://phpstan.org/error-identifiers/argument.type).
