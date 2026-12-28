# Rules: php-migration

Written by `composer docs` from `map/sets/php-migration.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Preset options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `assign_null_coalescing_to_coalesce_equal` |  | needs an extension rule |  | 27 |  |  |
| `heredoc_indentation` |  | partial | formatter | 10 of 11 |  | In one nowdoc case the expected closing marker mixes tabs and spaces, which PHP rejects. |
| `list_syntax` |  | needs an extension rule |  | 14 |  |  |
| `new_expression_parentheses` |  | needs an extension rule | formatter, PHP 8.4+ | 21 of 27 | 2 | Mago can keep or add parentheses around an anonymous class before member access. Formatted results differ in 3 passing cases. |
| `octal_notation` |  | done | `explicit-octal` | 5 of 5 |  |  |
| `phpdoc_readonly_class_comment_to_keyword` |  | needs an extension rule |  | 6 |  |  |
| `random_api_migration` | `{"replacements":{"mt_getrandmax":"getrandmax","mt_rand":"random_int","mt_srand":"srand","rand":"random_int"}}` | needs an extension rule |  | 8 |  |  |
| `ternary_to_null_coalescing` |  | needs an extension rule |  | 22 |  |  |
| `use_arrow_functions` |  | needs an extension rule |  | 19 |  |  |
