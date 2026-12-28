# Rules: spacing

Written by `composer docs` from `map/fixers/spacing.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `attribute_block_no_spaces` |  | done | this extension | 4 of 4 |  | Unlike PHP-CS-Fixer, a list that Mago's formatter keeps over several lines is left alone: two or more attributes of which one spans lines, or a comment on a line of its own or ending the `#[` line. Also unlike it, trims a list nested in the arguments of another, as `mago format` does. |
| `binary_operator_spaces` |  | done | formatter | 107 of 107 |  |  |
| `cast_spaces` |  | done | this extension | 11 of 11 |  |  |
| `compact_nullable_type_declaration` |  | done | formatter | 21 of 21 |  |  |
| `concat_space` |  | done | formatter | 8 of 8 |  |  |
| `declare_equal_normalize` |  | done | formatter | 6 of 6 |  |  |
| `declare_parentheses` |  | done | formatter | 3 of 3 |  |  |
| `function_declaration` | `{"closure_fn_spacing":"one"}` | done | formatter | 39 of 39 |  |  |
| `no_multiline_whitespace_around_double_arrow` |  | done | formatter | 5 of 5 |  |  |
| `no_space_around_double_colon` |  | done | formatter | 4 of 4 |  |  |
| `no_spaces_after_function_name` |  | done | formatter | 14 of 14 |  |  |
| `no_spaces_around_offset` |  | done | formatter | 24 of 24 |  |  |
| `object_operator_without_whitespace` |  | done | formatter | 8 of 8 |  |  |
| `operator_linebreak` | `{"only_booleans":true}` | partial | formatter | 11 of 12 |  | [Remaining cases](../../tests/Compatibility/known-failures/operator_linebreak.json) |
| `return_type_declaration` |  | done | formatter | 11 of 11 |  | Different layouts accepted in 1 case. |
| `single_space_around_construct` |  | done | formatter | 362 of 362 |  | Different layouts accepted in 8 cases. |
| `spaces_inside_parentheses` |  | done | formatter | 16 of 16 |  |  |
| `ternary_operator_spaces` |  | done | formatter | 15 of 15 |  |  |
| `type_declaration_spaces` | `{"elements":["function","property"]}` | done | formatter | 52 of 52 |  |  |
| `types_spaces` |  | partial | formatter | 14 of 14 | 1 | [Remaining cases](../../tests/Compatibility/known-failures/types_spaces.json) |
| `unary_operator_spaces` |  | done | formatter | 18 of 18 |  |  |
