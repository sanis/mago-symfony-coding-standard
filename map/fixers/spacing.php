<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'attribute_block_no_spaces' => Entry::extension('attribute_block_no_spaces', 'Unlike PHP-CS-Fixer, a list that Mago\'s formatter keeps over several lines is left alone: two or more attributes of which one spans lines, or a comment on a line of its own or ending the `#[` line. Also unlike it, trims a list nested in the arguments of another, as `mago format` does.'),
    'binary_operator_spaces' => Entry::formatter(),
    'cast_spaces' => Entry::extension('cast_spaces'),
    'compact_nullable_type_declaration' => Entry::formatter(),
    'concat_space' => Entry::formatter(),
    'declare_equal_normalize' => Entry::formatter(),
    'declare_parentheses' => Entry::formatter(),
    'function_declaration' => Entry::formatter(),
    'no_multiline_whitespace_around_double_arrow' => Entry::formatter(),
    'no_space_around_double_colon' => Entry::formatter(),
    'no_spaces_after_function_name' => Entry::formatter(),
    'no_spaces_around_offset' => Entry::formatter(),
    'object_operator_without_whitespace' => Entry::formatter(),
    'operator_linebreak' => Entry::formatter(),
    'return_type_declaration' => Entry::formatter(),
    'single_space_around_construct' => Entry::formatter(),
    'spaces_inside_parentheses' => Entry::formatter(),
    'ternary_operator_spaces' => Entry::formatter(),
    'type_declaration_spaces' => Entry::formatter(),
    'types_spaces' => Entry::formatter(),
    'unary_operator_spaces' => Entry::formatter(),
];
