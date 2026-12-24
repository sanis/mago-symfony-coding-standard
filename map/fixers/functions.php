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
    'is_null' => Entry::builtin('no-is-null'),
    'lambda_not_used_import' => Entry::reports('no-unused-closure-capture'),
    'logical_operators' => Entry::planned(),
    'long_to_shorthand_operator' => Entry::builtin('use-compound-assignment'),
    'modernize_strpos' => Entry::reports('str-contains str-starts-with'),
    'modernize_types_casting' => Entry::planned(),
    'native_constant_invocation' => Entry::planned(),
    'native_function_invocation' => Entry::planned('Mago\'s `no-fully-qualified-global-function` removes the `\\` Symfony wants and must stay off.'),
    'no_alias_functions' => Entry::builtin('no-alias-function', 'Mago knows more aliases than Symfony replaces, and drops a leading `\\`.'),
    'no_alias_language_construct_call' => Entry::planned(),
    'no_homoglyph_names' => Entry::planned(),
    'no_unreachable_default_argument_value' => Entry::planned(),
    'no_useless_concat_operator' => Entry::builtin('no-redundant-string-concat'),
    'no_useless_nullsafe_operator' => Entry::planned(),
    'no_useless_sprintf' => Entry::planned(),
    'pow_to_exponentiation' => Entry::planned(),
    'semicolon_after_instruction' => Entry::planned(),
    'set_type_to_cast' => Entry::planned(),
    'standardize_increment' => Entry::planned(),
    'standardize_not_equals' => Entry::planned(),
    'static_lambda' => Entry::planned('Mago\'s `prefer-static-closure` over-reports on these cases.'),
    'ternary_to_elvis_operator' => Entry::planned(),
];
