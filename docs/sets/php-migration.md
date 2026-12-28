# Rules: php-migration

Written by `composer docs` from `map/sets/php-migration.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Preset options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `assign_null_coalescing_to_coalesce_equal` |  | done | this extension | 27 of 27 |  | Unlike PHP-CS-Fixer, skips targets containing calls, increments, assignments or other side effects. |
| `heredoc_indentation` |  | partial | formatter | 10 of 11 |  | In one nowdoc case the expected closing marker mixes tabs and spaces, which PHP rejects. |
| `list_syntax` |  | done | this extension | 14 of 14 |  |  |
| `new_expression_parentheses` |  | needs an extension rule | formatter, PHP 8.4+ | 21 of 27 | 2 | Mago can keep or add parentheses around an anonymous class before member access. Formatted results differ in 3 passing cases. |
| `octal_notation` |  | done | `explicit-octal` | 5 of 5 |  |  |
| `phpdoc_readonly_class_comment_to_keyword` |  | done | this extension, needs `--potentially-unsafe`, PHP 8.2+ | 6 of 6 |  | Only readonly classes can extend a readonly class. Unlike PHP-CS-Fixer, skips classes with untyped or static properties or property defaults. |
| `random_api_migration` | `{"replacements":{"mt_getrandmax":"getrandmax","mt_rand":"random_int","mt_srand":"srand","rand":"random_int"}}` | done | this extension, needs `--potentially-unsafe` | 8 of 8 |  | `random_int` ignores seeds. Unlike PHP-CS-Fixer, handles zero-argument `mt_rand()` and leaves one-argument calls, named or unpacked arguments and locally shadowed replacements alone. |
| `ternary_to_null_coalescing` |  | done | this extension | 22 of 22 |  | Unlike PHP-CS-Fixer, also skips assignments, backticks and object creation inside `isset`. |
| `use_arrow_functions` |  | done | this extension, needs `--potentially-unsafe` | 19 of 19 |  | Arrows capture by value. As in PHP-CS-Fixer, a bare `return;` becomes `=> null`. Unlike PHP-CS-Fixer, leaves it alone for `void`, and skips commented captures, additional captures and operators that could become part of the arrow body. The built-in `prefer-arrow-function` changes some closures PHP-CS-Fixer leaves alone, so it stays off. |
