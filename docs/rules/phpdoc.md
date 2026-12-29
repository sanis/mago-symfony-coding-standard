# Rules: phpdoc

Written by `composer docs` from `map/fixers/phpdoc.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `align_multiline_comment` |  | done | formatter | 13 of 13 |  |  |
| `general_phpdoc_tag_rename` | `{"replacements":{"inheritDocs":"inheritDoc"}}` | done | this extension | 2 of 2 |  |  |
| `no_blank_lines_after_phpdoc` |  | done | this extension | 6 of 6 |  | Unlike PHP-CS-Fixer, it leaves a docblock that starts on the line of the opening tag, or after a space behind other code, as in `use X; /**` or `} /**`, where the formatter keeps the blank line or removes it itself. |
| `no_empty_phpdoc` |  | done | this extension | 10 of 10 |  | Unlike PHP-CS-Fixer, it leaves a space when removing the docblock would join two words, and leaves the docblock, without a report, where removing it, alone or along with other docblocks, would change the tokens around it, as in `(INT/** */)`. |
| `no_superfluous_phpdoc_tags` | `{"allow_hidden_params":true,"remove_inheritdoc":true}` | done | this extension | 128 of 128 |  | Unlike PHP-CS-Fixer, it resolves classes in group and comma-separated imports; reads the native type of a constructor parameter marked `final`, or `readonly` with a set visibility; checks the docblock of a promoted property declared `public`, `protected` or `private`; counts a parameter in a comment right after the `)` as declared; and keeps a `@var` whose `$this` type touches the end of the comment, such as `/** @var $this*/`. If removing a redundant tag such as `@var` empties a docblock on a promoted property, the rule removes the docblock in the same pass, even without `no_empty_phpdoc`. |
| `phpdoc_align` |  | done | this extension | 46 of 46 |  |  |
| `phpdoc_annotation_without_dot` |  | done | this extension | 9 of 9 |  |  |
| `phpdoc_indent` |  | done | formatter | 8 of 8 |  | Formatted results differ in 1 passing case. |
| `phpdoc_inline_tag_normalizer` |  | done | this extension | 58 of 58 |  |  |
| `phpdoc_no_access` |  | done | this extension | 2 of 2 |  | Unlike PHP-CS-Fixer, it leaves a space when removing a docblock left empty would join two words. It keeps that docblock, without a report, where the code would read as other tokens without it, or without it and other docblocks, such as a cast. |
| `phpdoc_no_alias_tag` | `{"replacements":{"const":"var","link":"see","property-read":"property","property-write":"property","type":"var"}}` | done | this extension | 9 of 9 |  |  |
| `phpdoc_no_package` |  | done | this extension | 3 of 3 |  | Unlike PHP-CS-Fixer, it leaves a space when removing a docblock left empty would join two words. It keeps that docblock, without a report, where the code would read as other tokens without it, or without it and other docblocks, such as a cast. |
| `phpdoc_no_useless_inheritdoc` |  | done | this extension | 13 of 13 |  | Unlike PHP-CS-Fixer, leaves the docblocks of an anonymous class whose constructor arguments hold a brace, as in `new class($a->{'b'}) {}`. |
| `phpdoc_order` | `{"order":["param","return","throws"]}` | done | this extension | 9 of 9 |  |  |
| `phpdoc_return_self_reference` |  | done | this extension | 12 of 12 |  | Unlike PHP-CS-Fixer, it also fixes the methods of an anonymous class whose arguments hold braces, such as a closure. It also keeps a literal type as written, where PHP-CS-Fixer drops a `$1` and halves a double backslash. |
| `phpdoc_scalar` | `{"types":["boolean","callback","double","integer","never-return","never-returns","no-return","real","str"]}` | done | this extension | 19 of 19 |  | Unlike PHP-CS-Fixer, which stops with an error, it leaves a text that only looks like a type as it is, such as `@return Covariant mapper`. It also keeps a literal type as written, where PHP-CS-Fixer drops a `$1` and halves a double backslash. |
| `phpdoc_separation` | `{"groups":[["Annotation","NamedArgumentConstructor","Target"],["author","copyright","license"],["category","package","subpackage"],["property","property-read","property-write"],["deprecated","link","see","since"]],"skip_unlisted_annotations":false}` | done | this extension | 21 of 21 |  |  |
| `phpdoc_single_line_var_spacing` |  | done | this extension | 2 of 2 |  |  |
| `phpdoc_summary` |  | done | this extension | 8 of 8 |  |  |
| `phpdoc_tag_type` | `{"tags":{"inheritDoc":"inline"}}` | done | this extension | 2 of 2 |  |  |
| `phpdoc_to_comment` | `{"allow_before_return_statement":false}` | done | this extension | 14 of 14 |  |  |
| `phpdoc_trim` |  | done | this extension | 5 of 5 |  |  |
| `phpdoc_trim_consecutive_blank_line_separation` |  | done | this extension | 4 of 4 |  |  |
| `phpdoc_types` |  | done | this extension | 25 of 25 |  | Unlike PHP-CS-Fixer, which stops with an error, it leaves a text that only looks like a type as it is, such as `@return Covariant mapper`. It also keeps a literal type as written, where PHP-CS-Fixer drops a `$1` and halves a double backslash. |
| `phpdoc_types_order` | `{"null_adjustment":"always_last","sort_algorithm":"none"}` | done | this extension | 24 of 24 |  | Unlike PHP-CS-Fixer, which stops with an error, it leaves a text that only looks like a type as it is, such as `@return Covariant mapper`. It also keeps a literal type as written, where PHP-CS-Fixer drops a `$1` and halves a double backslash. |
| `phpdoc_var_annotation_correct_order` |  | done | this extension | 12 of 12 |  | Unlike PHP-CS-Fixer, it never takes white space for the type, such as after `@var $this` with a trailing space or with two spaces before a name. |
| `phpdoc_var_without_name` |  | done | this extension | 32 of 32 |  |  |
