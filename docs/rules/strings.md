# Rules: strings

Written by `composer docs` from `map/fixers/strings.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `backtick_to_shell_exec` |  | done | this extension | 2 of 2 |  | Unlike PHP-CS-Fixer, leaves the command alone where `shell_exec` names another function, and writes `shell_exec("$b")`, not `shell_exec($b)`, for a command that is only a variable, as backticks make a string of it. |
| `echo_tag_syntax` |  | done | this extension | 9 of 9 |  |  |
| `no_binary_string` |  | done | `no-redundant-binary-string-prefix` | 15 of 15 |  |  |
| `no_mixed_echo_print` |  | done | this extension | 10 of 10 |  | Unlike PHP-CS-Fixer, changes only a `print` that is a whole statement, as `echo` cannot stand in `for (;; print 1)` or before `or`. |
| `simple_to_complex_string_variable` |  | done | this extension | 5 of 5 |  | Unlike PHP-CS-Fixer, also escapes a `$` that follows an escaped backslash. |
| `single_quote` |  | done | this extension | 13 of 13 |  |  |
| `string_length_to_empty` |  | done | this extension, needs `--potentially-unsafe` | 22 of 22 |  | Unlike PHP-CS-Fixer, leaves a comparison that another operator would split, as in `(int) strlen($a) > 0`, and keeps the parentheses around an `is_null()` argument, which `is_null` needs. As PHP-CS-Fixer, changes the result where the argument of `strlen()` is `null`, `false` or an object whose string is empty. Unlike it, leaves a call assigned by reference. |
| `string_line_ending` |  | done | this extension, needs `--potentially-unsafe` | 13 of 13 |  | Unlike PHP-CS-Fixer, leaves form feeds, vertical tabs, U+0085, U+2028 and U+2029, which it replaces with a line feed. |
