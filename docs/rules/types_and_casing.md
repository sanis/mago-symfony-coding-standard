# Rules: types and casing

Written by `composer docs` from `map/fixers/types_and_casing.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `class_reference_name_casing` |  | done | this extension | 11 of 11 |  | Unlike PHP-CS-Fixer, only names used as a class are changed: a constant or label such as `error` keeps its casing. |
| `constant_case` |  | done | formatter | 19 of 19 |  |  |
| `declare_strict_types` | `{"strategy":"remove"}` | done | this extension, needs `--potentially-unsafe` | 13 of 13 |  | Only the `remove` strategy. Off in the preset: it writes Symfony's own policy, and its fix changes how every scalar argument of the file is coerced. |
| `integer_literal_case` |  | done | this extension | 11 of 11 |  |  |
| `lowercase_cast` |  | done | formatter | 40 of 40 |  |  |
| `lowercase_keywords` |  | done | `symfony/lowercase_keywords` then formatter | 10 of 10 |  |  |
| `lowercase_static_reference` |  | done | formatter | 22 of 22 |  |  |
| `magic_constant_casing` |  | done | this extension | 13 of 13 |  | Unlike PHP-CS-Fixer, a static call of a method called `Class` keeps its casing. |
| `magic_method_casing` |  | done | this extension | 42 of 42 |  | Unlike PHP-CS-Fixer, the property in `new $a->__GET()` keeps its casing. Also unlike it, handles an anonymous class with a closure in its constructor arguments. |
| `native_function_casing` |  | done | this extension | 7 of 7 |  | Unlike PHP-CS-Fixer, leaves a partial application, as in `sQrT(4, ...)`. |
| `native_type_declaration_casing` |  | done | formatter | 56 of 56 |  |  |
| `no_short_bool_cast` |  | done | this extension | 3 of 3 |  | Unlike PHP-CS-Fixer, `!!$a instanceof A` is left alone, as a cast would bind to `$a` only. |
| `no_unset_cast` |  | not possible |  | 0 |  | The `(unset)` cast does not compile on PHP 8. |
| `nullable_type_declaration` |  | done | formatter | 14 of 14 |  |  |
| `nullable_type_declaration_for_default_null_value` |  | done | this extension | 61 of 61 |  |  |
| `ordered_types` | `{"null_adjustment":"always_last","sort_algorithm":"none"}` | done | formatter | 10 of 10 |  | Formatted results differ in 1 passing case. |
| `short_scalar_cast` |  | done | this extension | 20 of 20 |  |  |
