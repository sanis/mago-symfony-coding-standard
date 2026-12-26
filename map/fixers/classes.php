<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'class_attributes_separation' => Entry::formatter(),
    'class_definition' => Entry::formatter(),
    'modern_serialization_methods' => Entry::planned(),
    'modifier_keywords' => Entry::formatter()->needsRule(),
    'new_with_parentheses' => Entry::formatter(),
    'no_blank_lines_after_class_opening' => Entry::formatter(),
    'no_null_property_initialization' => Entry::reports('no-null-property-init'),
    'no_php4_constructor' => Entry::reports('no-legacy-constructor')->needsRule(),
    'no_unneeded_final_method' => Entry::reports('no-redundant-final')->needsRule(),
    'ordered_class_elements' => Entry::planned('Symfony only asks for trait imports first.'),
    'ordered_traits' => Entry::planned(),
    'protected_to_private' => Entry::planned('Mago\'s `no-protected-in-final` can cause a fatal error when a used trait declares the same property, so it stays off.'),
    'psr_autoloading' => Entry::planned('Mago\'s `file-name` reports a mismatch but over-reports on these cases.'),
    'self_accessor' => Entry::builtin('prefer-self', 'With `--potentially-unsafe`, Mago also replaces the class name inside closures (`A::class`, `A::X`, `new A()`, `A::f()`), which means another class once the closure is rebound.')->needsRule()->potentiallyUnsafe(),
    'single_class_element_per_statement' => Entry::planned(),
    'single_trait_insert_per_statement' => Entry::formatter(),
];
