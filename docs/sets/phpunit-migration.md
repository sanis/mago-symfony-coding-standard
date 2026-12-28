# Rules: phpunit-migration

Written by `composer docs` from `map/sets/phpunit-migration.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Preset options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `php_unit_assert_new_names` |  | done | this extension, needs `--potentially-unsafe` | 1 of 1 |  | Check for overridden assertions. As in PHP-CS-Fixer’s test, the directory and file renames end in `IsNotWriteable`. PHPUnit 12 spells them `IsNotWritable`. |
| `php_unit_attributes` |  | done | this extension | 74 of 74 |  | Requires PHPUnit 10 or later. As upstream, treats a name ending in `Trait` as a trait for `@covers` and gives existing attributes precedence. Unlike PHP-CS-Fixer, leaves a block alone if conversion would lose metadata, repeat a non-repeatable attribute or change how a class name resolves. A later pass of `no_empty_phpdoc` removes empty multiline blocks. |
| `php_unit_data_provider_static` | `{"force":true}` | done | this extension, needs `--potentially-unsafe` | 9 of 9 |  | With `force`, providers using `$this` also become static. Calling one can fail with “Using $this when not in object context”. |
| `php_unit_dedicate_assert` | `{"target":"5.6"}` | done | this extension, needs `--potentially-unsafe` | 84 of 84 |  | Writes the final assertion, e.g. `assertIsInt`, directly. Cases include the result of `php_unit_dedicate_assert_internal_type` and resolve `is_long` through `no_alias_functions`. Check overrides, the evaluation order of swapped string arguments and undefined variables passed to `empty`. As upstream, leading comments on type checks can be lost. Unlike PHP-CS-Fixer, skips named or unpacked function arguments and two-argument counts, nested non-test classes and locally shadowed functions. |
| `php_unit_dedicate_assert_internal_type` | `{"target":"7.5"}` | omitted |  | 1 |  | PHPUnit 9 removed `assertInternalType()`. |
| `php_unit_expectation` | `{"target":"8.4"}` | omitted |  | 11 |  | PHPUnit 6 removed `setExpectedException()`. |
| `php_unit_mock` | `{"target":"5.5"}` | omitted |  | 5 |  | PHPUnit 6 removed `getMock()`. |
| `php_unit_namespaced` | `{"target":"6.0"}` | omitted |  | 12 |  | PHPUnit 6 removed `PHPUnit_Framework_TestCase`. |
| `php_unit_no_expectation_annotation` | `{"target":"4.3"}` | omitted |  | 19 |  | PHPUnit 9 removed `@expectedException`. |
