# Rules: functions

Written by `composer docs` from `map/fixers/functions.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them come out exactly. "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `combine_nested_dirname` |  | needs an extension rule |  | 11 |  |  |
| `dir_constant` |  | needs an extension rule |  | 14 |  |  |
| `ereg_to_preg` |  | needs an extension rule |  | 16 |  |  |
| `error_suppression` |  | needs an extension rule |  | 8 |  |  |
| `fopen_flag_order` |  | needs an extension rule |  | 6 |  |  |
| `fopen_flags` | `{"b_mode":false}` | needs an extension rule |  | 5 |  |  |
| `function_to_constant` |  | needs an extension rule |  | 18 |  |  |
| `get_class_to_class_keyword` |  | needs an extension rule |  | 11 |  |  |
| `implode_call` |  | needs an extension rule |  | 15 |  |  |
| `increment_style` |  | done | `prefer-pre-increment` | 18 of 18 |  |  |
| `is_null` |  | needs an extension rule |  | 47 |  | Mago's `no-is-null` drops needed parentheses, turning `$a === is_null($x)` into a parse error, so it stays off. |
| `lambda_not_used_import` |  | needs an extension rule | `no-unused-closure-capture` (no exact fix) | 8 of 9 | 2 |  |
| `logical_operators` |  | needs an extension rule |  | 8 |  |  |
| `long_to_shorthand_operator` |  | needs an extension rule |  | 61 |  | Mago's `use-compound-assignment` can cause a fatal error on string offsets, and runs `$a[$i++]` once instead of twice, so it stays off. |
| `modernize_strpos` |  | needs an extension rule | `str-contains`, `str-starts-with` (no exact fix) | 17 of 17 |  | With `--potentially-unsafe`, Mago also rewrites `strpos() == 0` and a namespace's own `strpos()`, which changes what the code does. |
| `modernize_types_casting` |  | needs an extension rule |  | 20 |  |  |
| `native_constant_invocation` | `{"strict":false}` | needs an extension rule |  | 17 |  |  |
| `native_function_invocation` | `{"include":["@compiler_optimized"],"scope":"namespaced","strict":true}` | needs an extension rule |  | 11 |  | Mago's `no-fully-qualified-global-function` removes the `\` Symfony wants and must stay off. |
| `no_alias_functions` |  | needs an extension rule | `no-alias-function`, needs `--potentially-unsafe` | 160 of 241 | 247 | Mago also renames aliases Symfony leaves alone, drops a leading `\`, and renames a call to a namespace's own function that has an alias's name, such as `join()`. |
| `no_alias_language_construct_call` |  | needs an extension rule |  | 3 |  |  |
| `no_homoglyph_names` |  | needs an extension rule |  | 17 |  |  |
| `no_unreachable_default_argument_value` |  | needs an extension rule |  | 28 |  |  |
| `no_useless_concat_operator` |  | needs an extension rule |  | 19 |  | Mago's `no-redundant-string-concat` also joins strings split over lines, which Symfony keeps, so it stays off. |
| `no_useless_nullsafe_operator` |  | needs an extension rule |  | 2 |  |  |
| `no_useless_sprintf` |  | needs an extension rule |  | 8 |  |  |
| `pow_to_exponentiation` |  | needs an extension rule |  | 40 |  |  |
| `semicolon_after_instruction` |  | needs an extension rule |  | 7 |  |  |
| `set_type_to_cast` |  | needs an extension rule |  | 18 |  |  |
| `standardize_increment` |  | needs an extension rule |  | 82 |  |  |
| `standardize_not_equals` |  | needs an extension rule |  | 1 |  |  |
| `static_lambda` |  | needs an extension rule |  | 16 |  | Mago's `prefer-static-closure` over-reports on these cases. |
| `ternary_to_elvis_operator` |  | needs an extension rule |  | 56 |  |  |
