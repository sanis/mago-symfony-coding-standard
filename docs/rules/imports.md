# Rules: imports

Written by `composer docs` from `map/fixers/imports.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them come out exactly. "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `blank_line_between_import_groups` |  | partial | formatter | 12 of 13 |  |  |
| `clean_namespace` |  | not possible |  | 0 |  | Spaces inside a namespaced name do not parse on PHP 8. |
| `fully_qualified_strict_types` |  | needs an extension rule |  | 83 |  | Mago's `no-fully-qualified-global-class-like` contradicts `global_namespace_import` and must stay off. |
| `global_namespace_import` | `{"import_classes":false,"import_constants":false,"import_functions":false}` | needs an extension rule |  | 15 |  |  |
| `no_leading_import_slash` |  | needs an extension rule |  | 9 |  |  |
| `no_leading_namespace_whitespace` |  | partial | formatter | 13 of 14 |  |  |
| `no_unneeded_import_alias` |  | needs an extension rule |  | 7 |  |  |
| `no_unused_imports` |  | needs an extension rule | `no-redundant-use` | 5 of 68 | 12 | Mago also drops imports from the global namespace that do nothing, and leaves a blank line where an import was. |
| `ordered_imports` | `{"imports_order":["class","function","const"],"sort_algorithm":"alpha"}` | needs an extension rule | formatter | 37 of 47 | 2 |  |
| `single_import_per_statement` |  | needs an extension rule | formatter | 13 of 18 | 1 |  |
| `single_line_after_imports` |  | needs an extension rule | formatter | 23 of 36 | 10 |  |
