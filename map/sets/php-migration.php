<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'assign_null_coalescing_to_coalesce_equal' => Entry::extension('assign_null_coalescing_to_coalesce_equal', 'Unlike PHP-CS-Fixer, skips targets containing calls, increments, assignments or other side effects.'),
    'heredoc_indentation' => Entry::formatter('In one nowdoc case the expected closing marker mixes tabs and spaces, which PHP rejects.'),
    'list_syntax' => Entry::extension('list_syntax'),
    'new_expression_parentheses' => Entry::formatter('Mago can keep or add parentheses around an anonymous class before member access.', php: '8.4')->needsRule(),
    'octal_notation' => Entry::builtin('explicit-octal'),
    'phpdoc_readonly_class_comment_to_keyword' => Entry::extension('phpdoc_readonly_class_comment_to_keyword', 'Only readonly classes can extend a readonly class. Unlike PHP-CS-Fixer, skips classes with untyped or static properties or property defaults.', php: '8.2')->potentiallyUnsafe(),
    'random_api_migration' => Entry::extension('random_api_migration', '`random_int` ignores seeds. Unlike PHP-CS-Fixer, handles zero-argument `mt_rand()` and leaves one-argument calls, named or unpacked arguments and locally shadowed replacements alone.')->potentiallyUnsafe(),
    'ternary_to_null_coalescing' => Entry::extension('ternary_to_null_coalescing', 'Unlike PHP-CS-Fixer, also skips assignments, backticks and object creation inside `isset`.'),
    'use_arrow_functions' => Entry::extension('use_arrow_functions', 'Arrows capture by value. As in PHP-CS-Fixer, a bare `return;` becomes `=> null`. Unlike PHP-CS-Fixer, leaves it alone for `void`, and skips commented captures, additional captures and operators that could become part of the arrow body. The built-in `prefer-arrow-function` changes some closures PHP-CS-Fixer leaves alone, so it stays off.')->potentiallyUnsafe(),
];
