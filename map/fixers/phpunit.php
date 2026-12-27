<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'php_unit_construct' => Entry::extension('php_unit_construct', 'Unlike PHP-CS-Fixer, leaves a call alone that unpacks arguments, or names one the dedicated assertion does not have, and an assertion the class declares itself.')->potentiallyUnsafe(),
    'php_unit_fqcn_annotation' => Entry::extension('php_unit_fqcn_annotation', 'Unlike PHP-CS-Fixer, leaves docblocks before the class\'s own alone.'),
    'php_unit_method_casing' => Entry::extension('php_unit_method_casing', 'Unlike PHP-CS-Fixer, leaves alone magic methods, those of anonymous classes and one the class refers to: called on `$this`, `self`, `static`, `parent` or the class by name, named in a string in an attribute or in a `@dataProvider` tag that names no other class, or in a callable on the class itself: `[$this, "x"]`, `[self::class, "x"]` or `"self::x"`, also with `static` or the class\'s name instead of `self`, though a change of letter case only is held back just by a string in an attribute or a `@dataProvider` tag; keeps `@depends` naming a method that keeps its name, while the kept method\'s own `@depends` follows; and treats as taken the name `php_unit_test_annotation` gives a method with `@test`. As PHP-CS-Fixer, renames nothing outside the class. Mago\'s `method-name` reports a snake_case name too; one fix clears both.'),
    'php_unit_mock_short_will_return' => Entry::extension('php_unit_mock_short_will_return', 'Unlike PHP-CS-Fixer, leaves `will()` alone when it gets more than the stub, calls something on it, or the stub is a method a test class of the file declares itself.')->potentiallyUnsafe(),
    'php_unit_set_up_tear_down_visibility' => Entry::extension('php_unit_set_up_tear_down_visibility')->potentiallyUnsafe(),
    'php_unit_test_annotation' => Entry::extension('php_unit_test_annotation', 'As PHP-CS-Fixer, renames an abstract method, which breaks a subclass that implements it under the old name without a docblock. Unlike PHP-CS-Fixer, leaves alone magic methods, those of anonymous classes, a method whose new name is taken and one the class refers to: called on `$this`, `self`, `static`, `parent` or the class by name, named in a string in an attribute or in a `@dataProvider` tag that names no other class, or in a callable on the class itself: `[$this, "x"]`, `[self::class, "x"]` or `"self::x"`, also with `static` or the class\'s name instead of `self`; keeps `@depends` naming a method that keeps its name; rewrites `@depends` only for a plain method name or one after the class\'s own name; and needs a whole `@test` tag, not `@testWith` or `@testdox`.')->potentiallyUnsafe(),
];
