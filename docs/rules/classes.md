# Rules: classes

Written by `composer docs` from `map/fixers/classes.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them come out exactly. "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `class_attributes_separation` | `{"elements":{"method":"one"}}` | partial | formatter | 34 of 41 |  |  |
| `class_definition` | `{"single_line":true}` | partial | formatter | 76 of 93 | 3 |  |
| `modern_serialization_methods` |  | needs an extension rule |  | 3 |  |  |
| `modifier_keywords` |  | needs an extension rule | formatter | 10 of 37 |  |  |
| `new_with_parentheses` | `{"anonymous_class":false}` | partial | formatter | 35 of 38 |  |  |
| `no_blank_lines_after_class_opening` |  | done | formatter | 9 of 9 |  |  |
| `no_null_property_initialization` |  | needs an extension rule | `no-null-property-init` (no exact fix) | 36 of 38 |  |  |
| `no_php4_constructor` |  | needs an extension rule | `no-legacy-constructor` (no exact fix) | 16 of 24 | 1 |  |
| `no_unneeded_final_method` |  | needs an extension rule | `no-redundant-final` (no exact fix) | 18 of 23 |  |  |
| `ordered_class_elements` | `{"order":["use_trait"]}` | needs an extension rule |  | 7 |  | Symfony only asks for trait imports first. |
| `ordered_traits` |  | needs an extension rule |  | 17 |  |  |
| `protected_to_private` |  | needs an extension rule |  | 21 |  | Mago's `no-protected-in-final` can cause a fatal error when a used trait declares the same property, so it stays off. |
| `psr_autoloading` |  | needs an extension rule |  | 22 |  | Mago's `file-name` reports a mismatch but over-reports on these cases. |
| `self_accessor` |  | needs an extension rule | `prefer-self`, needs `--potentially-unsafe` | 7 of 24 | 2 | With `--potentially-unsafe`, Mago also replaces the class name inside closures (`A::class`, `A::X`, `new A()`, `A::f()`), which means another class once the closure is rebound. |
| `single_class_element_per_statement` |  | needs an extension rule |  | 43 |  |  |
| `single_trait_insert_per_statement` |  | partial | formatter | 9 of 11 |  |  |
