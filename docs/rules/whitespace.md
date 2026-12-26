# Rules: whitespace

Written by `composer docs` from `map/fixers/whitespace.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them come out exactly. "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `array_indentation` |  | done | formatter | 66 of 66 |  |  |
| `blank_line_after_namespace` |  | done | formatter | 13 of 13 |  |  |
| `blank_line_after_opening_tag` |  | done | formatter | 9 of 9 |  |  |
| `blank_line_before_statement` | `{"statements":["return"]}` | partial | formatter | 7 of 8 | 1 |  |
| `blank_lines_before_namespace` |  | partial | formatter | 5 of 6 |  |  |
| `encoding` |  | needs an extension rule |  | 2 |  | A rule has to remove a byte order mark. |
| `full_opening_tag` |  | needs an extension rule |  | 12 |  | Mago's `no-short-opening-tag` turns `<?echo` into `<?phpecho`, which does not run, so it stays off. |
| `indentation_type` |  | done | formatter | 26 of 26 |  |  |
| `line_ending` |  | done | formatter | 15 of 15 |  |  |
| `linebreak_after_opening_tag` |  | done | formatter | 4 of 4 |  |  |
| `method_argument_space` | `{"after_heredoc":true,"on_multiline":"ignore"}` | done | formatter | 43 of 43 |  |  |
| `no_closing_tag` |  | partial | formatter | 10 of 11 |  |  |
| `no_extra_blank_lines` | `{"tokens":["attribute","case","continue","curly_brace_block","default","extra","parenthesis_brace_block","square_brace_block","switch","throw","use"]}` | partial | formatter | 27 of 33 | 4 |  |
| `no_multiple_statements_per_line` |  | done | formatter | 2 of 2 |  |  |
| `no_singleline_whitespace_before_semicolons` |  | done | formatter | 6 of 6 |  |  |
| `no_trailing_whitespace` |  | done | formatter | 14 of 14 |  |  |
| `no_whitespace_in_blank_line` |  | done | formatter | 9 of 9 |  |  |
| `non_printable_character` |  | needs an extension rule |  | 23 |  |  |
| `single_blank_line_at_eof` |  | done | formatter | 11 of 11 |  |  |
| `space_after_semicolon` | `{"remove_in_empty_for_expressions":true}` | partial | formatter | 21 of 21 | 1 |  |
| `statement_indentation` | `{"stick_comment_to_next_continuous_control_statement":true}` | partial | formatter | 68 of 72 | 4 |  |
