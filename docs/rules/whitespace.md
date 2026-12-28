# Rules: whitespace

Written by `composer docs` from `map/fixers/whitespace.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `array_indentation` |  | done | formatter | 66 of 66 |  |  |
| `blank_line_after_namespace` |  | done | formatter | 13 of 13 |  |  |
| `blank_line_after_opening_tag` |  | done | formatter | 9 of 9 |  |  |
| `blank_line_before_statement` | `{"statements":["return"]}` | partial | formatter | 7 of 8 | 1 | [Remaining cases](../../tests/Compatibility/known-failures/blank_line_before_statement.json) |
| `blank_lines_before_namespace` |  | done | `symfony/blank_lines_before_namespace` then formatter | 6 of 6 |  |  |
| `encoding` |  | done | this extension | 2 of 2 |  |  |
| `full_opening_tag` |  | done | this extension | 12 of 12 |  | Unlike PHP-CS-Fixer, leaves a file alone that would no longer parse. |
| `indentation_type` |  | done | formatter | 26 of 26 |  |  |
| `line_ending` |  | done | formatter | 15 of 15 |  |  |
| `linebreak_after_opening_tag` |  | done | formatter | 4 of 4 |  |  |
| `method_argument_space` | `{"after_heredoc":true,"on_multiline":"ignore"}` | done | formatter | 43 of 43 |  |  |
| `no_closing_tag` |  | done | `symfony/no_closing_tag` then formatter | 11 of 11 |  | Unlike PHP-CS-Fixer, preserve any output after the tag. |
| `no_extra_blank_lines` | `{"tokens":["attribute","case","continue","curly_brace_block","default","extra","parenthesis_brace_block","square_brace_block","switch","throw","use"]}` | partial | formatter | 29 of 33 | 2 | [Remaining cases](../../tests/Compatibility/known-failures/no_extra_blank_lines.json) Different layouts accepted in 2 cases. |
| `no_multiple_statements_per_line` |  | done | formatter | 3 of 3 |  |  |
| `no_singleline_whitespace_before_semicolons` |  | done | formatter | 6 of 6 |  |  |
| `no_trailing_whitespace` |  | done | formatter | 14 of 14 |  |  |
| `no_whitespace_in_blank_line` |  | done | formatter | 9 of 9 |  |  |
| `non_printable_character` |  | done | this extension, needs `--potentially-unsafe` | 23 of 23 |  | Unlike PHP-CS-Fixer, keeps the value of a string, also where it has a `b` prefix or a backslash stands before the character, and leaves alone a comment or variable that would stop being one, inline HTML that would become code, and heredoc or nowdoc text that would then end early. As PHP-CS-Fixer, removes a zero-width character from a variable name, which then names another variable. |
| `single_blank_line_at_eof` |  | done | formatter | 11 of 11 |  |  |
| `space_after_semicolon` | `{"remove_in_empty_for_expressions":true}` | partial | formatter | 21 of 21 | 1 | [Remaining cases](../../tests/Compatibility/known-failures/space_after_semicolon.json) |
| `statement_indentation` | `{"stick_comment_to_next_continuous_control_statement":true}` | partial | formatter | 71 of 76 | 5 | [Remaining cases](../../tests/Compatibility/known-failures/statement_indentation.json) |
