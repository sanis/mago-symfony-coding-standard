<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'php_unit_construct' => Entry::extension('php_unit_construct', 'Unlike PHP-CS-Fixer, leaves a call alone that unpacks arguments, or names one the dedicated assertion does not have.')->potentiallyUnsafe(),
    'php_unit_fqcn_annotation' => Entry::extension('php_unit_fqcn_annotation'),
    'php_unit_method_casing' => Entry::extension('php_unit_method_casing', 'As PHP-CS-Fixer, renames the method and `@depends`, not other places that name it. Unlike PHP-CS-Fixer, leaves magic methods and those of anonymous classes alone. Mago\'s `method-name` reports a snake_case name too; one fix clears both.'),
    'php_unit_mock_short_will_return' => Entry::extension('php_unit_mock_short_will_return', 'Unlike PHP-CS-Fixer, leaves `will()` alone when it gets more than the stub, or calls something on it.')->potentiallyUnsafe(),
    'php_unit_set_up_tear_down_visibility' => Entry::extension('php_unit_set_up_tear_down_visibility')->potentiallyUnsafe(),
    'php_unit_test_annotation' => Entry::extension('php_unit_test_annotation', 'As PHP-CS-Fixer, renames an abstract method, which breaks a subclass that implements it under the old name without a docblock. Unlike PHP-CS-Fixer, leaves magic methods, those of anonymous classes and a method whose new name is taken alone, rewrites `@depends` only for a plain method name, and needs a whole `@test` tag, not `@testWith` or `@testdox`.')->potentiallyUnsafe(),
];
