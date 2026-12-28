<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'class_reference_name_casing' => Entry::extension('class_reference_name_casing', 'Unlike PHP-CS-Fixer, only names used as a class are changed: a constant or label such as `error` keeps its casing.'),
    'constant_case' => Entry::formatter(),
    'integer_literal_case' => Entry::extension('integer_literal_case'),
    'lowercase_cast' => Entry::formatter(),
    'lowercase_keywords' => Entry::finishedBy('symfony/lowercase_keywords'),
    'lowercase_static_reference' => Entry::formatter(),
    'magic_constant_casing' => Entry::extension('magic_constant_casing', 'Unlike PHP-CS-Fixer, a static call of a method called `Class` keeps its casing.'),
    'magic_method_casing' => Entry::extension('magic_method_casing', 'Unlike PHP-CS-Fixer, the property in `new $a->__GET()` keeps its casing. Also unlike it, handles an anonymous class with a closure in its constructor arguments.'),
    'native_function_casing' => Entry::extension('native_function_casing', 'Unlike PHP-CS-Fixer, leaves a partial application, as in `sQrT(4, ...)`.'),
    'native_type_declaration_casing' => Entry::formatter(),
    'no_short_bool_cast' => Entry::extension('no_short_bool_cast', 'Unlike PHP-CS-Fixer, `!!$a instanceof A` is left alone, as a cast would bind to `$a` only.'),
    'no_unset_cast' => Entry::impossible('The `(unset)` cast does not compile on PHP 8.'),
    'nullable_type_declaration' => Entry::formatter(),
    'nullable_type_declaration_for_default_null_value' => Entry::extension('nullable_type_declaration_for_default_null_value'),
    'ordered_types' => Entry::formatter(),
    'short_scalar_cast' => Entry::extension('short_scalar_cast'),
    'declare_strict_types' => Entry::extension('declare_strict_types', 'Only the `remove` strategy. Off in the preset: it writes Symfony\'s own policy, and its fix changes how every scalar argument of the file is coerced.')->potentiallyUnsafe(),
];
