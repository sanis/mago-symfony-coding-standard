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
| `is_null` |  | done | this extension, needs `--potentially-unsafe` | 47 of 47 |  | Unlike PHP-CS-Fixer, adds parentheses where another operator would split the comparison, and keeps those of an argument that binds no tighter than `===` or that `string_length_to_empty` turns into such a comparison. |
| `lambda_not_used_import` |  | needs an extension rule | `no-unused-closure-capture` (no exact fix) | 8 of 9 | 2 |  |
| `logical_operators` |  | needs an extension rule |  | 8 |  |  |
| `long_to_shorthand_operator` |  | needs an extension rule |  | 61 |  | Mago's `use-compound-assignment` can cause a fatal error on string offsets, and runs `$a[$i++]` once instead of twice, so it stays off. |
| `modernize_strpos` |  | done | this extension, needs `--potentially-unsafe` | 17 of 17 |  | Unlike PHP-CS-Fixer, leaves a call where the new name would reach a namespace's own function or an import, where the file declares either name as a global function, where another operator would split the comparison, as in `(int) strpos($a, $b) === 0`, where `false` is a constant or property, as in `Flag::FALSE`, or where an argument is unpacked and may hold an `$offset`. |
| `modernize_types_casting` |  | done | this extension, needs `--potentially-unsafe` | 20 of 20 |  | Unlike PHP-CS-Fixer with this rule alone, puts a cast that is the base of `pow()` in parentheses, as in `pow(((int) $a), 2)`, which `pow_to_exponentiation` needs, and one before a member or a call, as in `((string) $a)->length`. |
| `native_constant_invocation` | `{"strict":false}` | needs an extension rule |  | 17 |  |  |
| `native_function_invocation` | `{"include":["@compiler_optimized"],"scope":"namespaced","strict":true}` | done | this extension, needs `--potentially-unsafe` | 11 of 11 |  | Unlike PHP-CS-Fixer, keeps a `\` without which the name would reach a namespace's own function or an import. |
| `no_alias_functions` |  | done | this extension, needs `--potentially-unsafe` | 241 of 241 |  | Unlike PHP-CS-Fixer, leaves an alias where the new name would reach a namespace's own function or an import, or where the file declares either name as a global function. |
| `no_alias_language_construct_call` |  | needs an extension rule |  | 3 |  |  |
| `no_homoglyph_names` |  | needs an extension rule |  | 17 |  |  |
| `no_unreachable_default_argument_value` |  | needs an extension rule |  | 28 |  |  |
| `no_useless_concat_operator` |  | needs an extension rule |  | 19 |  | Mago's `no-redundant-string-concat` also joins strings split over lines, which Symfony keeps, so it stays off. |
| `no_useless_nullsafe_operator` |  | needs an extension rule |  | 2 |  |  |
| `no_useless_sprintf` |  | needs an extension rule |  | 8 |  |  |
| `pow_to_exponentiation` |  | done | this extension, needs `--potentially-unsafe` | 40 of 40 |  | Unlike PHP-CS-Fixer, puts the result in parentheses before another `**`, an offset, a member or a call, and an `is_null()` operand in parentheses, which `is_null` needs. |
| `semicolon_after_instruction` |  | needs an extension rule |  | 7 |  |  |
| `set_type_to_cast` |  | done | this extension, needs `--potentially-unsafe` | 18 of 18 |  | Unlike PHP-CS-Fixer, rewrites a call only when `;`, a closing tag or the end of the file follows, so not `settype(...) or ...`, and leaves one in a `for` header. |
| `standardize_increment` |  | needs an extension rule |  | 82 |  |  |
| `standardize_not_equals` |  | needs an extension rule |  | 1 |  |  |
| `static_lambda` |  | needs an extension rule |  | 16 |  | Mago's `prefer-static-closure` over-reports on these cases. |
| `ternary_to_elvis_operator` |  | needs an extension rule |  | 56 |  |  |
