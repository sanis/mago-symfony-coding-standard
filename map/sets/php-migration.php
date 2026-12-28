<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'assign_null_coalescing_to_coalesce_equal' => Entry::extension('assign_null_coalescing_to_coalesce_equal', 'Unlike PHP-CS-Fixer, skips targets with calls, assignments, increments, `print` or, on PHP 8.4+, instance property access that could run hooks.'),
    'heredoc_indentation' => Entry::formatter('In one nowdoc case the expected closing marker mixes tabs and spaces, which PHP rejects.'),
    'list_syntax' => Entry::extension('list_syntax'),
    'new_expression_parentheses' => Entry::formatter('Mago can keep or add parentheses around an anonymous class before member access.', php: '8.4')->needsRule(),
    'octal_notation' => Entry::builtin('explicit-octal'),
    'phpdoc_readonly_class_comment_to_keyword' => Entry::extension('phpdoc_readonly_class_comment_to_keyword', 'Subclasses must also be readonly. Unlike PHP-CS-Fixer, skips classes with a parent, a subclass in the file, attributes, trait uses, hooks, by-reference promotions or untyped, static or defaulted properties.', php: '8.2')->potentiallyUnsafe(),
    'random_api_migration' => Entry::extension('random_api_migration', '`random_int` ignores seeds and throws if dynamic bounds are reversed. Unlike PHP-CS-Fixer, skips reversed integer literals, one-argument `mt_rand`, named or unpacked arguments and locally shadowed names.')->potentiallyUnsafe(),
    'ternary_to_null_coalescing' => Entry::extension('ternary_to_null_coalescing', 'Unlike PHP-CS-Fixer, skips assignments, backticks, object creation, `print` and, on PHP 8.4+, instance property access that could run hooks inside `isset`.'),
    'use_arrow_functions' => Entry::extension('use_arrow_functions', 'Arrows capture by value. As in PHP-CS-Fixer, a bare `return;` becomes `=> null`. Unlike PHP-CS-Fixer, skips bare returns in `void` closures, constant expressions, commented captures, indirect variable reads such as `compact`, `get_defined_vars` or `${x}`, new captures and operators that could become part of the arrow body. The built-in `prefer-arrow-function` changes some closures PHP-CS-Fixer leaves alone, so it stays off.')->potentiallyUnsafe(),
];
