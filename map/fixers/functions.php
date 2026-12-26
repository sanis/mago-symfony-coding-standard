<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'combine_nested_dirname' => Entry::planned(),
    'dir_constant' => Entry::planned(),
    'ereg_to_preg' => Entry::planned(),
    'error_suppression' => Entry::planned(),
    'fopen_flag_order' => Entry::planned(),
    'fopen_flags' => Entry::planned(),
    'function_to_constant' => Entry::planned(),
    'get_class_to_class_keyword' => Entry::planned(),
    'implode_call' => Entry::planned(),
    'increment_style' => Entry::builtin('prefer-pre-increment'),
    'is_null' => Entry::extension('is_null', 'Unlike PHP-CS-Fixer, adds parentheses where another operator would split the comparison, and keeps those of an argument that binds no tighter than `===` or that `string_length_to_empty` turns into such a comparison.')->potentiallyUnsafe(),
    'lambda_not_used_import' => Entry::reports('no-unused-closure-capture'),
    'logical_operators' => Entry::planned(),
    'long_to_shorthand_operator' => Entry::planned('Mago\'s `use-compound-assignment` can cause a fatal error on string offsets, and runs `$a[$i++]` once instead of twice, so it stays off.'),
    'modernize_strpos' => Entry::extension('modernize_strpos', 'Unlike PHP-CS-Fixer, leaves a call where the new name would reach a namespace\'s own function or an import, where the file declares either name as a global function, where another operator would split the comparison, as in `(int) strpos($a, $b) === 0`, where `false` is a constant or property, as in `Flag::FALSE`, or where an argument is unpacked and may hold an `$offset`.')->potentiallyUnsafe(),
    'modernize_types_casting' => Entry::extension('modernize_types_casting', 'Unlike PHP-CS-Fixer with this rule alone, puts a cast that is the base of `pow()` in parentheses, as in `pow(((int) $a), 2)`, which `pow_to_exponentiation` needs, and one before a member or a call, as in `((string) $a)->length`.')->potentiallyUnsafe(),
    'native_constant_invocation' => Entry::planned(),
    'native_function_invocation' => Entry::extension('native_function_invocation', 'Unlike PHP-CS-Fixer, keeps a `\\` without which the name would reach a namespace\'s own function or an import.')->potentiallyUnsafe(),
    'no_alias_functions' => Entry::extension('no_alias_functions', 'Unlike PHP-CS-Fixer, leaves an alias where the new name would reach a namespace\'s own function or an import, or where the file declares either name as a global function.')->potentiallyUnsafe(),
    'no_alias_language_construct_call' => Entry::planned(),
    'no_homoglyph_names' => Entry::planned(),
    'no_unreachable_default_argument_value' => Entry::planned(),
    'no_useless_concat_operator' => Entry::planned('Mago\'s `no-redundant-string-concat` also joins strings split over lines, which Symfony keeps, so it stays off.'),
    'no_useless_nullsafe_operator' => Entry::planned(),
    'no_useless_sprintf' => Entry::planned(),
    'pow_to_exponentiation' => Entry::extension('pow_to_exponentiation', 'Unlike PHP-CS-Fixer, puts the result in parentheses before another `**`, an offset, a member or a call, and an `is_null()` operand in parentheses, which `is_null` needs.')->potentiallyUnsafe(),
    'semicolon_after_instruction' => Entry::planned(),
    'set_type_to_cast' => Entry::extension('set_type_to_cast', 'Unlike PHP-CS-Fixer, rewrites a call only when `;`, a closing tag or the end of the file follows, so not `settype(...) or ...`, and leaves one in a `for` header.')->potentiallyUnsafe(),
    'standardize_increment' => Entry::planned(),
    'standardize_not_equals' => Entry::planned(),
    'static_lambda' => Entry::planned('Mago\'s `prefer-static-closure` over-reports on these cases.'),
    'ternary_to_elvis_operator' => Entry::planned(),
];
