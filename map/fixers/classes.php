<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'class_attributes_separation' => Entry::formatter(),
    'class_definition' => Entry::formatter(),
    'modern_serialization_methods' => Entry::extension('modern_serialization_methods')->potentiallyUnsafe(),
    'modifier_keywords' => Entry::extension('modifier_keywords'),
    'new_with_parentheses' => Entry::formatter(),
    'no_blank_lines_after_class_opening' => Entry::formatter(),
    'no_null_property_initialization' => Entry::extension('no_null_property_initialization'),
    'no_php4_constructor' => Entry::extension('no_php4_constructor')->potentiallyUnsafe(),
    'no_unneeded_final_method' => Entry::extension('no_unneeded_final_method')->potentiallyUnsafe(),
    'ordered_class_elements' => Entry::extension('ordered_class_elements'),
    'ordered_traits' => Entry::extension('ordered_traits')->potentiallyUnsafe(),
    'protected_to_private' => Entry::extension('protected_to_private'),
    'psr_autoloading' => Entry::planned('Mago\'s `file-name` reports a mismatch but over-reports on these cases.'),
    'self_accessor' => Entry::extension('self_accessor')->potentiallyUnsafe(),
    'single_class_element_per_statement' => Entry::extension('single_class_element_per_statement'),
    'single_trait_insert_per_statement' => Entry::formatter(),
];
