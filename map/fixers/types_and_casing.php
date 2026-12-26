<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'class_reference_name_casing' => Entry::extension('class_reference_name_casing', 'Unlike PHP-CS-Fixer, only names used as a class are changed: a constant, label or named argument such as `error` keeps its casing, as does an unqualified name that a grouped or comma-separated `use` imports.'),
    'constant_case' => Entry::formatter(),
    'integer_literal_case' => Entry::extension('integer_literal_case'),
    'lowercase_cast' => Entry::formatter(),
    'lowercase_keywords' => Entry::formatter(),
    'lowercase_static_reference' => Entry::formatter(),
    'magic_constant_casing' => Entry::extension('magic_constant_casing', 'Unlike PHP-CS-Fixer, a static call of a method called `Class` and a member named like a magic constant keep their casing.'),
    'magic_method_casing' => Entry::extension('magic_method_casing', 'Unlike PHP-CS-Fixer, the property in `new $a->__GET()` keeps its casing.'),
    'native_function_casing' => Entry::extension('native_function_casing'),
    'native_type_declaration_casing' => Entry::formatter(),
    'no_short_bool_cast' => Entry::extension('no_short_bool_cast', 'Unlike PHP-CS-Fixer, `!!$a instanceof A` is left alone, as a cast would bind to `$a` only.'),
    'no_unset_cast' => Entry::impossible('The `(unset)` cast does not compile on PHP 8.'),
    'nullable_type_declaration' => Entry::formatter(),
    'nullable_type_declaration_for_default_null_value' => Entry::extension('nullable_type_declaration_for_default_null_value'),
    'ordered_types' => Entry::formatter(),
    'short_scalar_cast' => Entry::extension('short_scalar_cast'),
];
