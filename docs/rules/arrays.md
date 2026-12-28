# Rules: arrays

Written by `composer docs` from `map/fixers/arrays.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `array_push` |  | done | this extension, needs `--potentially-unsafe` | 29 of 29 |  | Unlike PHP-CS-Fixer, leaves a call in a `for` header, and one whose first argument `[]` cannot follow: a literal, a constant, a first-class callable or an expression in parentheses. As PHP-CS-Fixer, appends to the result of any other call, as in `foo()[] = 1`. |
| `array_syntax` |  | done | `array-style` | 15 of 15 |  |  |
| `no_trailing_comma_in_singleline` |  | done | formatter | 35 of 35 |  | Formatted results differ in 1 passing case. |
| `no_whitespace_before_comma_in_array` | `{"after_heredoc":true}` | done | formatter | 16 of 16 |  |  |
| `normalize_index_brace` |  | not possible |  | 0 |  | Curly brace offsets (`$a{0}`) do not parse on PHP 8. |
| `trailing_comma_in_multiline` | `{"after_heredoc":true,"elements":["array_destructuring","arrays","match","parameters"]}` | done | formatter | 30 of 30 |  | Formatted results differ in 1 passing case. |
| `trim_array_spaces` |  | done | this extension | 61 of 61 |  |  |
| `whitespace_after_comma_in_array` |  | done | formatter | 14 of 14 |  |  |
