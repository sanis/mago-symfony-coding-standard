# Rules: imports

Written by `composer docs` from `map/fixers/imports.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `blank_line_between_import_groups` |  | done | formatter | 13 of 13 |  | Formatted results differ in 1 passing case. |
| `clean_namespace` |  | not possible |  | 0 |  | Spaces inside a namespaced name do not parse on PHP 8. |
| `fully_qualified_strict_types` |  | done | this extension | 83 of 83 |  | Unlike PHP-CS-Fixer, leaves a name as it is where the short one would mean another class or, in a docblock, a template or type alias, and keeps the backslash that `global_namespace_import` writes, so that the two do not undo each other. Writes no name that would start with `namespace\`. Also unlike it, shortens a name in a file that holds nothing but the docblock. |
| `global_namespace_import` | `{"import_classes":false,"import_constants":false,"import_functions":false}` | done | this extension | 17 of 17 |  | Unlike PHP-CS-Fixer, adds the backslash to the type of a by-reference parameter that is variadic or of an arrow function, as in `function f(Foo &...$a)` and `fn(Foo &$a)`. Writes no backslash in a docblock before a name after `::`, which is a member, nor into a variable, a quoted string or an array or object key. |
| `no_leading_import_slash` |  | done | this extension | 9 of 9 |  |  |
| `no_leading_namespace_whitespace` |  | done | formatter | 14 of 14 |  | Formatted results differ in 1 passing case. |
| `no_unneeded_import_alias` |  | done | this extension | 7 of 7 |  |  |
| `no_unused_imports` |  | done | this extension | 68 of 68 |  | Unlike PHP-CS-Fixer, reads the `function` or `const` of each name in a group, so that a used one stays, and counts the type of a by-reference parameter as a use where that one is variadic or of an arrow function, as in `function f(Foo &...$a)` and `fn(Foo &$a)`. Removes an unused import of the file's own namespace once, so that its neighbours are not joined or commented out. Leaves imports alone where removing one would comment out code or another import. |
| `ordered_imports` | `{"imports_order":["class","function","const"],"sort_algorithm":"alpha"}` | done | this extension | 47 of 47 |  | Unlike PHP-CS-Fixer, leaves imports alone where sorting would not parse, would import something else or would comment out code, and where a comment follows the `}` of a group. |
| `single_import_per_statement` |  | done | this extension | 18 of 18 |  | Unlike PHP-CS-Fixer, leaves imports alone where splitting them would give code that does not parse or imports something else, or would comment out code. |
| `single_line_after_imports` |  | done | this extension | 36 of 36 |  | Unlike PHP-CS-Fixer, leaves an import alone that has no `;` and a line comment before its `?>`, and asks for no blank line between the last import and the end of a file with other code, or the `}` of a namespace, as the formatter removes it, and none after a docblock written against the `;` of an import, as in `use X;/**`, which the formatter moves to its own line. As PHP-CS-Fixer, asks for one at the end of a file of nothing but imports, which the formatter removes again. |
