# Rules: phpunit

Written by `composer docs` from `map/fixers/phpunit.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them come out exactly. "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `php_unit_construct` |  | done | this extension, needs `--potentially-unsafe` | 72 of 72 |  | Unlike PHP-CS-Fixer, leaves a call alone that unpacks arguments, or names one the dedicated assertion does not have. |
| `php_unit_fqcn_annotation` |  | done | this extension | 1 of 1 |  |  |
| `php_unit_method_casing` |  | done | this extension | 30 of 30 |  | As PHP-CS-Fixer, renames the method and `@depends`, not other places that name it. Unlike PHP-CS-Fixer, leaves magic methods and those of anonymous classes alone. Mago's `method-name` reports a snake_case name too; one fix clears both. |
| `php_unit_mock_short_will_return` |  | done | this extension, needs `--potentially-unsafe` | 9 of 9 |  | Unlike PHP-CS-Fixer, leaves `will()` alone when it gets more than the stub, or calls something on it. |
| `php_unit_set_up_tear_down_visibility` |  | done | this extension, needs `--potentially-unsafe` | 10 of 10 |  |  |
| `php_unit_test_annotation` |  | done | this extension, needs `--potentially-unsafe` | 16 of 16 |  | As PHP-CS-Fixer, renames an abstract method, which breaks a subclass that implements it under the old name without a docblock. Unlike PHP-CS-Fixer, leaves magic methods, those of anonymous classes and a method whose new name is taken alone, rewrites `@depends` only for a plain method name, and needs a whole `@test` tag, not `@testWith` or `@testdox`. |
