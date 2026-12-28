# Rules: phpunit

Written by `composer docs` from `map/fixers/phpunit.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `php_unit_construct` |  | done | this extension, needs `--potentially-unsafe` | 72 of 72 |  | Unlike PHP-CS-Fixer, leaves a call alone that unpacks arguments, or names one the dedicated assertion does not have, and an assertion the class declares itself. |
| `php_unit_fqcn_annotation` |  | done | this extension | 1 of 1 |  | Unlike PHP-CS-Fixer, leaves docblocks before the class's own alone. |
| `php_unit_method_casing` |  | done | this extension | 30 of 30 |  | Unlike PHP-CS-Fixer, leaves alone magic methods, those of anonymous classes and one the class refers to: called on `$this`, `self`, `static`, `parent` or the class by name, named in a string in an attribute or in a `@dataProvider` tag that names no other class, or in a callable on the class itself: `[$this, "x"]`, `[self::class, "x"]` or `"self::x"`, also with `static` or the class's name instead of `self`, though a change of letter case only is held back just by a string in an attribute or a `@dataProvider` tag; keeps `@depends` naming a method that keeps its name, while the kept method's own `@depends` follows; and treats as taken the name `php_unit_test_annotation` gives a method with `@test`. As PHP-CS-Fixer, renames nothing outside the class. Mago's `method-name` reports a snake_case name too; one fix clears both. |
| `php_unit_mock_short_will_return` |  | done | this extension, needs `--potentially-unsafe` | 9 of 9 |  | Unlike PHP-CS-Fixer, leaves `will()` alone when it gets more than the stub, calls something on it, or the stub is a method a test class of the file declares itself. |
| `php_unit_set_up_tear_down_visibility` |  | done | this extension, needs `--potentially-unsafe` | 10 of 10 |  |  |
| `php_unit_test_annotation` |  | done | this extension, needs `--potentially-unsafe` | 16 of 16 |  | As PHP-CS-Fixer, renames an abstract method, which breaks a subclass that implements it under the old name without a docblock. Unlike PHP-CS-Fixer, leaves alone magic methods, those of anonymous classes, a method whose new name is taken and one the class refers to: called on `$this`, `self`, `static`, `parent` or the class by name, named in a string in an attribute or in a `@dataProvider` tag that names no other class, or in a callable on the class itself: `[$this, "x"]`, `[self::class, "x"]` or `"self::x"`, also with `static` or the class's name instead of `self`; keeps `@depends` naming a method that keeps its name; rewrites `@depends` only for a plain method name or one after the class's own name; and needs a whole `@test` tag, not `@testWith` or `@testdox`. |
