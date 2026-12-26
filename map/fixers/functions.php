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
    'is_null' => Entry::planned('Mago\'s `no-is-null` drops needed parentheses, turning `$a === is_null($x)` into a parse error, so it stays off.'),
    'lambda_not_used_import' => Entry::reports('no-unused-closure-capture'),
    'logical_operators' => Entry::planned(),
    'long_to_shorthand_operator' => Entry::planned('Mago\'s `use-compound-assignment` can cause a fatal error on string offsets, and runs `$a[$i++]` once instead of twice, so it stays off.'),
    'modernize_strpos' => Entry::reports('str-contains str-starts-with', 'With `--potentially-unsafe`, Mago also rewrites `strpos() == 0` and a namespace\'s own `strpos()`, which changes what the code does.'),
    'modernize_types_casting' => Entry::planned(),
    'native_constant_invocation' => Entry::planned(),
    'native_function_invocation' => Entry::planned('Mago\'s `no-fully-qualified-global-function` removes the `\\` Symfony wants and must stay off.'),
    'no_alias_functions' => Entry::builtin('no-alias-function', 'Mago also renames aliases Symfony leaves alone, drops a leading `\\`, and renames a call to a namespace\'s own function that has an alias\'s name, such as `join()`.')->needsRule()->potentiallyUnsafe(),
    'no_alias_language_construct_call' => Entry::planned(),
    'no_homoglyph_names' => Entry::planned(),
    'no_unreachable_default_argument_value' => Entry::planned(),
    'no_useless_concat_operator' => Entry::planned('Mago\'s `no-redundant-string-concat` also joins strings split over lines, which Symfony keeps, so it stays off.'),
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
