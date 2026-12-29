# Invalid regular expression

Written by `composer docs` from `map/static-checks.php`.

Enable `symfony-regex/invalid-pattern` with the [static checks preset](../../README.md#optional-static-checks)
or add this plugin to your analyzer configuration.

```toml
[analyzer]
plugins = ["symfony-regex"]
```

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

See also PHPStan’s [`regexp.pattern`](https://phpstan.org/error-identifiers/regexp.pattern).
