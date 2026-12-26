# Rules: control structures

Written by `composer docs` from `map/fixers/control_structures.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them come out exactly. "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `braces_position` | `{"allow_single_line_anonymous_functions":true,"allow_single_line_empty_anonymous_classes":true}` | partial | formatter | 33 of 39 |  |  |
| `control_structure_braces` |  | needs an extension rule | `block-statement` (no exact fix) | 13 of 13 | 8 |  |
| `control_structure_continuation_position` |  | done | formatter | 10 of 10 |  |  |
| `elseif` |  | needs an extension rule |  | 6 |  |  |
| `empty_loop_body` | `{"style":"braces"}` | needs an extension rule |  | 6 |  |  |
| `empty_loop_condition` |  | needs an extension rule |  | 7 |  |  |
| `include` |  | partial | formatter | 121 of 126 |  |  |
| `no_alternative_syntax` |  | needs an extension rule | `no-alternative-syntax` (no exact fix) | 15 of 15 |  |  |
| `no_empty_statement` |  | needs an extension rule | `no-noop` | 39 of 49 |  |  |
| `no_unneeded_braces` | `{"namespaces":true}` | needs an extension rule | formatter | 1 of 8 |  |  |
| `no_unneeded_control_parentheses` | `{"statements":["break","clone","continue","echo_print","negative_instanceof","others","return","switch_case","yield","yield_from"]}` | partial | formatter | 159 of 162 | 3 |  |
| `no_useless_else` |  | needs an extension rule |  | 115 |  | Mago's `no-redundant-else` moves a function or class declared in the `else` up a level, where PHP declares it before the condition is checked, so it stays off. |
| `no_useless_return` |  | needs an extension rule |  | 6 |  |  |
| `single_line_throw` |  | needs an extension rule | formatter | 3 of 28 | 6 | The formatter joins no lines of a `throw` on its own. |
| `switch_case_semicolon_to_colon` |  | done | `deprecated-switch-semicolon`, PHP 8.5+ | 12 of 12 |  |  |
| `switch_case_space` |  | done | formatter | 12 of 12 |  |  |
| `switch_continue_to_break` |  | partial | `switch-continue-to-break` | 9 of 9 | 2 |  |
| `yoda_style` |  | needs an extension rule | `yoda-conditions` | 76 of 111 | 11 | Still needs an own rule with a safe fix: Mago also swaps comparisons with an array or a function call that PHP-CS-Fixer leaves, so the plain fix can change behaviour when the call changes the other side, and it misses comparisons such as `foo() === 1`. |
