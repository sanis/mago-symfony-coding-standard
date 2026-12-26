# Rules: strings

Written by `composer docs` from `map/fixers/strings.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them come out exactly. "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `backtick_to_shell_exec` |  | needs an extension rule | `deprecated-shell-execute-string` (no exact fix), PHP 8.5+ | 2 of 2 | 3 |  |
| `echo_tag_syntax` |  | needs an extension rule |  | 9 |  |  |
| `no_binary_string` |  | done | `no-redundant-binary-string-prefix` | 15 of 15 |  |  |
| `no_mixed_echo_print` |  | needs an extension rule |  | 10 |  |  |
| `simple_to_complex_string_variable` |  | needs an extension rule |  | 5 |  | Mago's `braced-string-interpolation` also braces `"$name"`, which Symfony leaves as it is, so it stays off. |
| `single_quote` |  | needs an extension rule | formatter | 9 of 13 |  |  |
| `string_length_to_empty` |  | done | this extension, needs `--potentially-unsafe` | 22 of 22 |  | Unlike PHP-CS-Fixer, leaves a comparison that another operator would split, as in `(int) strlen($a) > 0`, and keeps the parentheses around an `is_null()` argument, which `is_null` needs. As PHP-CS-Fixer, changes the result where the argument of `strlen()` is `null`, `false` or an object whose string is empty. |
| `string_line_ending` |  | needs an extension rule | formatter | 10 of 13 |  |  |
