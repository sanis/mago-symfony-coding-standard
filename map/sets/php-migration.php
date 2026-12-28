<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'assign_null_coalescing_to_coalesce_equal' => Entry::planned(),
    'heredoc_indentation' => Entry::formatter('In one nowdoc case the expected closing marker mixes tabs and spaces, which PHP rejects.'),
    'list_syntax' => Entry::planned(),
    'new_expression_parentheses' => Entry::formatter('Mago can keep or add parentheses around an anonymous class before member access.', php: '8.4')->needsRule(),
    'octal_notation' => Entry::builtin('explicit-octal'),
    'phpdoc_readonly_class_comment_to_keyword' => Entry::planned(),
    'random_api_migration' => Entry::planned(),
    'ternary_to_null_coalescing' => Entry::planned(),
    'use_arrow_functions' => Entry::planned(),
];
