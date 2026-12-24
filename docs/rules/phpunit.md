# Rules: phpunit

Written by `composer docs` from `map/fixers/phpunit.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them come out exactly. "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `php_unit_construct` |  | needs an extension rule | `use-specific-assertions`, needs `--potentially-unsafe` | 49 of 72 | 2 |  |
| `php_unit_fqcn_annotation` |  | needs an extension rule |  | 1 |  |  |
| `php_unit_method_casing` |  | needs an extension rule |  | 30 |  |  |
| `php_unit_mock_short_will_return` |  | needs an extension rule |  | 9 |  |  |
| `php_unit_set_up_tear_down_visibility` |  | needs an extension rule |  | 10 |  |  |
| `php_unit_test_annotation` |  | needs an extension rule |  | 16 |  |  |
