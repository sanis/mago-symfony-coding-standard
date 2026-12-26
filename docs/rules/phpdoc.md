# Rules: phpdoc

Written by `composer docs` from `map/fixers/phpdoc.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them come out exactly. "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `align_multiline_comment` |  | done | formatter | 13 of 13 |  |  |
| `general_phpdoc_tag_rename` | `{"replacements":{"inheritDocs":"inheritDoc"}}` | needs an extension rule |  | 2 |  |  |
| `no_blank_lines_after_phpdoc` |  | needs an extension rule |  | 6 |  |  |
| `no_empty_phpdoc` |  | needs an extension rule |  | 10 |  |  |
| `no_superfluous_phpdoc_tags` | `{"allow_hidden_params":true,"remove_inheritdoc":true}` | done | this extension | 127 of 127 |  | Unlike PHP-CS-Fixer, it resolves classes in group and comma-separated imports; reads the native type of a constructor parameter marked `final`, or `readonly` with a set visibility; checks the docblock of a promoted property declared `public`, `protected` or `private`; and counts a parameter in a comment right after the `)` as declared. |
| `phpdoc_align` |  | needs an extension rule |  | 46 |  |  |
| `phpdoc_annotation_without_dot` |  | needs an extension rule |  | 9 |  |  |
| `phpdoc_indent` |  | partial | formatter | 7 of 8 |  |  |
| `phpdoc_inline_tag_normalizer` |  | needs an extension rule |  | 58 |  |  |
| `phpdoc_no_access` |  | needs an extension rule |  | 2 |  |  |
| `phpdoc_no_alias_tag` | `{"replacements":{"const":"var","link":"see","property-read":"property","property-write":"property","type":"var"}}` | needs an extension rule |  | 9 |  |  |
| `phpdoc_no_package` |  | needs an extension rule |  | 3 |  |  |
| `phpdoc_no_useless_inheritdoc` |  | needs an extension rule |  | 13 |  |  |
| `phpdoc_order` | `{"order":["param","return","throws"]}` | done | this extension | 9 of 9 |  |  |
| `phpdoc_return_self_reference` |  | needs an extension rule |  | 12 |  |  |
| `phpdoc_scalar` | `{"types":["boolean","callback","double","integer","never-return","never-returns","no-return","real","str"]}` | needs an extension rule |  | 19 |  |  |
| `phpdoc_separation` | `{"groups":[["Annotation","NamedArgumentConstructor","Target"],["author","copyright","license"],["category","package","subpackage"],["property","property-read","property-write"],["deprecated","link","see","since"]],"skip_unlisted_annotations":false}` | done | this extension | 21 of 21 |  |  |
| `phpdoc_single_line_var_spacing` |  | needs an extension rule | formatter | 1 of 2 |  |  |
| `phpdoc_summary` |  | needs an extension rule |  | 8 |  |  |
| `phpdoc_tag_type` | `{"tags":{"inheritDoc":"inline"}}` | needs an extension rule |  | 2 |  |  |
| `phpdoc_to_comment` | `{"allow_before_return_statement":false}` | needs an extension rule |  | 14 |  |  |
| `phpdoc_trim` |  | needs an extension rule |  | 5 |  |  |
| `phpdoc_trim_consecutive_blank_line_separation` |  | needs an extension rule |  | 4 |  |  |
| `phpdoc_types` |  | needs an extension rule |  | 24 |  |  |
| `phpdoc_types_order` | `{"null_adjustment":"always_last","sort_algorithm":"none"}` | needs an extension rule |  | 24 |  |  |
| `phpdoc_var_annotation_correct_order` |  | needs an extension rule |  | 12 |  |  |
| `phpdoc_var_without_name` |  | needs an extension rule |  | 32 |  |  |
