# Rules: php-migration

Written by `composer docs` from `map/sets/php-migration.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Preset options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `assign_null_coalescing_to_coalesce_equal` |  | done | this extension | 27 of 27 |  | Unlike PHP-CS-Fixer, limits assignment targets to simple variables, properties and offsets. Keys can include constants and strict comparisons. Skips `$GLOBALS` lookups and unpacking. On PHP 8.4+, both `??=` and `??` fixes skip dynamic property names like `$obj->$key` and any property name with a hook declared anywhere in the file. A name like `${C::$key}` can trigger fewer string conversions. With overloaded offsets, magic properties or hooks declared elsewhere, `??=` can skip a write. |
| `heredoc_indentation` |  | partial | formatter | 10 of 11 |  | In one nowdoc case the expected closing marker mixes tabs and spaces, which PHP rejects. |
| `list_syntax` |  | done | this extension | 14 of 14 |  |  |
| `new_expression_parentheses` |  | needs an extension rule | formatter, PHP 8.4+ | 21 of 27 | 2 | Mago can keep or add parentheses around an anonymous class before member access. Formatted results differ in 3 passing cases. |
| `octal_notation` |  | done | `explicit-octal` | 5 of 5 |  |  |
| `phpdoc_readonly_class_comment_to_keyword` |  | done | this extension, needs `--potentially-unsafe`, PHP 8.2+ | 6 of 6 |  | Subclasses must also be readonly. Check external interfaces that require a writable property. Unlike PHP-CS-Fixer, skips classes with a parent, a local subclass, a local interface declaring properties, attributes, trait uses, hooks, by-reference promotions or untyped, static or defaulted properties. |
| `random_api_migration` | `{"replacements":{"mt_getrandmax":"getrandmax","mt_rand":"random_int","mt_srand":"srand","rand":"random_int"}}` | done | this extension, needs `--potentially-unsafe` | 8 of 8 |  | `random_int` ignores seeds and throws if dynamic bounds are reversed. Unlike PHP-CS-Fixer, skips reversed integer literals, one-argument `mt_rand`, named or unpacked arguments and locally shadowed names. Skips qualified replacements that could lose their global binding in a reopened namespace. |
| `ternary_to_null_coalescing` |  | done | this extension | 22 of 22 |  | Unlike PHP-CS-Fixer, limits operands inside `isset` to simple variables, properties and offsets. Keys can include constants and strict comparisons. Skips `$GLOBALS` lookups, unpacking and final keys like `"2fa"`. See the `??=` rule above for the PHP 8.4+ property checks. Depending on runtime types, dynamic keys and overloaded access can make `??` return a different value, emit a warning or throw an exception. A name like `$obj->$key` can trigger fewer string conversions. With overloaded offsets, magic properties or hooks declared elsewhere, `??` can return the fallback when the ternary returns `null`. |
| `use_arrow_functions` |  | done | this extension, needs `--potentially-unsafe` | 19 of 19 |  | Arrows capture by value. For PHP targets below 8.6, skips closures inside arrows to avoid adding captures to the enclosing arrow. As in PHP-CS-Fixer, a bare `return;` becomes `=> null`. Unlike PHP-CS-Fixer, skips bare returns in `void` closures, constant expressions, signatures containing closures or arrows, commented captures, indirect variable reads such as `compact`, `get_defined_vars` or `${x}`, new captures in the converted closure and operators that could become part of the arrow body. The built-in `prefer-arrow-function` changes some closures PHP-CS-Fixer leaves alone, so it stays off. |
