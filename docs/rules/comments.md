# Rules: comments

Written by `composer docs` from `map/fixers/comments.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them come out exactly. "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `no_break_comment` |  | done | this extension | 91 of 91 |  | Unlike PHP-CS-Fixer, leaves the cases of an enum alone, and passes over an `if` with all its branches, a loop, a `switch` or an anonymous class to where it really ends, braces or not, so that nothing after it is missed. A case where that end is not certain, as with a label in place of a body, stays as it is. So does one with an `exit` or `die` that does not start a statement, as in `$a or exit;`, or with a ternary other than `?:`, a closure or an arrow function outside brackets in its own `case` expression, and one that declares an `enum`, `interface` or `trait` directly in its body. The `:` that ends that expression is looked for past brackets and `?:`, as in `case f(x: 1):`. Also unlike PHP-CS-Fixer, adds the comment after a case that declares a `class`. |
| `no_empty_comment` |  | done | this extension | 20 of 20 |  | Unlike PHP-CS-Fixer, leaves an empty comment, and does not report it, where removing it would change the tokens around it, as in `return/**/1` or `(INT/**/)`. |
| `no_trailing_whitespace_in_comment` |  | done | formatter | 6 of 6 |  |  |
| `single_line_comment_spacing` |  | done | this extension | 5 of 5 |  |  |
| `single_line_comment_style` | `{"comment_types":["hash"]}` | done | this extension | 7 of 7 |  | Unlike PHP-CS-Fixer, leaves a `#` comment that stands right after a `/`, as `//` would take that `/` into the comment. |
