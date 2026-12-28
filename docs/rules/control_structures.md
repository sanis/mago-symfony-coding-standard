# Rules: control structures

Written by `composer docs` from `map/fixers/control_structures.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `braces_position` | `{"allow_single_line_anonymous_functions":true,"allow_single_line_empty_anonymous_classes":true}` | partial | formatter | 38 of 42 | 1 | [Remaining cases](../../tests/Compatibility/known-failures/braces_position.json) Different layouts accepted in 3 cases. |
| `control_structure_braces` |  | done | this extension | 20 of 20 |  | Unlike PHP-CS-Fixer, leaves a statement with a label in place of a body, such as `if ($a) l: f();`, where `f()` always runs, and does not take a loop after `do ... while (...);` into the body around it. A body that ends in `?>` before `else`, `elseif` or the `while` of a `do` gets braces only once `mago format` has turned the `?>` into `;`. |
| `control_structure_continuation_position` |  | done | formatter | 10 of 10 |  |  |
| `elseif` |  | done | this extension | 6 of 6 |  | Unlike PHP-CS-Fixer, keeps an `else if` with a comment right after the `else`, which it would delete. |
| `empty_loop_body` | `{"style":"braces"}` | done | this extension | 6 of 6 |  | Unlike PHP-CS-Fixer, keeps the `;` of a `do` without braces, which it would turn into a parse error. |
| `empty_loop_condition` |  | done | this extension | 7 of 7 |  | Unlike PHP-CS-Fixer, keeps `for (;;):`, which it would turn into a parse error, a `do` loop that no `;` ends, and a loop with a line comment in what would be replaced. |
| `include` |  | partial | formatter | 125 of 126 |  | [Remaining cases](../../tests/Compatibility/known-failures/include.json) Different layouts accepted in 4 cases. |
| `no_alternative_syntax` |  | done | this extension | 15 of 15 |  | Unlike PHP-CS-Fixer, keeps an `if` whose braces would take the `else` of an `if` around it. |
| `no_empty_statement` |  | done | this extension | 49 of 49 |  | Unlike PHP-CS-Fixer, keeps a `set;` hook after one such as `&get;`. |
| `no_unneeded_braces` | `{"namespaces":true}` | done | this extension | 8 of 8 |  | Unlike PHP-CS-Fixer, keeps `use A\{function b};`, which it would turn into a parse error. |
| `no_unneeded_control_parentheses` | `{"statements":["break","clone","continue","echo_print","negative_instanceof","others","return","switch_case","yield","yield_from"]}` | partial | formatter | 159 of 162 | 3 | [Remaining cases](../../tests/Compatibility/known-failures/no_unneeded_control_parentheses.json) |
| `no_useless_else` |  | done | this extension | 115 of 115 |  | Unlike PHP-CS-Fixer, keeps the `else` after `$a or exit;`, and where the whole `if` is the body of a loop or condition without braces, one that another `else` follows, and one after a loop or `switch` that has no braces around it. |
| `no_useless_return` |  | done | this extension | 6 of 6 |  |  |
| `single_line_throw` |  | needs an extension rule | this extension | 22 of 28 |  | Unlike PHP-CS-Fixer, leaves a `throw` whose line comment holds `*/`, and one that `mago format` would split again: with a closure, `match` or anonymous class whose braces are not empty, with an attribute on a closure or anonymous class or two attribute groups in a row, with one of the three in a ternary before its `:` or a closure or `match` after it, with a comment after the last argument, next to a comma in an array or on the line of the `(` of a call, with a `/** */` comment over several lines that follows no comma, or with a line wider than 1000 columns, the `print-width` of the preset, once joined. It also leaves a `throw` with a string over several lines between the `?` and the `:` of a ternary or next to a keyed item, a closure, an anonymous class or another such string, and one with a ternary and two or more keyed items, closures or anonymous classes. This list may not be complete: where `mago format` and `mago lint` still disagree on a `throw`, put its message or arguments in a variable. A `throw` inside a ternary is joined only up to the `:`. |
| `switch_case_semicolon_to_colon` |  | done | `deprecated-switch-semicolon`, PHP 8.5+ | 12 of 12 |  |  |
| `switch_case_space` |  | done | formatter | 13 of 13 |  |  |
| `switch_continue_to_break` |  | partial | `switch-continue-to-break` | 10 of 10 | 2 | [Remaining cases](../../tests/Compatibility/known-failures/switch_continue_to_break.json) |
| `yoda_style` |  | done | this extension | 111 of 111 |  | Unlike PHP-CS-Fixer, adds a space where swapping would join two words, as in `return$a===null;`, and leaves a comparison alone when its right side is an expression such as `$a[0] + 1` or `$o->$name`, since swapping would change the order of evaluation, or starts with `include`, `require`, `print`, `yield` or `throw`, which PHP-CS-Fixer would turn into a parse error. |
