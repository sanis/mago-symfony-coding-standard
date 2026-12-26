<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'class_reference_name_casing' => Entry::planned(),
    'constant_case' => Entry::formatter(),
    'integer_literal_case' => Entry::planned(),
    'lowercase_cast' => Entry::formatter(),
    'lowercase_keywords' => Entry::formatter(),
    'lowercase_static_reference' => Entry::formatter(),
    'magic_constant_casing' => Entry::planned(),
    'magic_method_casing' => Entry::planned(),
    'native_function_casing' => Entry::extension('native_function_casing'),
    'native_type_declaration_casing' => Entry::formatter(),
    'no_short_bool_cast' => Entry::reports('no-short-bool-cast'),
    'no_unset_cast' => Entry::impossible('The `(unset)` cast does not compile on PHP 8.'),
    'nullable_type_declaration' => Entry::formatter(),
    'nullable_type_declaration_for_default_null_value' => Entry::builtin('explicit-nullable-param', '', '8.4')->needsRule(),
    'ordered_types' => Entry::formatter(),
    'short_scalar_cast' => Entry::builtin('deprecated-cast', '', '8.5')->needsRule(),
];
