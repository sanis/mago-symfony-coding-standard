<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'assign_null_coalescing_to_coalesce_equal' => Entry::extension('assign_null_coalescing_to_coalesce_equal', 'Unlike PHP-CS-Fixer, limits assignment targets to simple variables, properties and offsets. Keys can include constants and strict comparisons. Skips `$GLOBALS` lookups, unpacking and PHP 8.4+ instance property access. A name like `${C::$key}` can trigger fewer string conversions. With overloaded offsets or magic properties, `??=` can skip a write.'),
    'heredoc_indentation' => Entry::formatter('In one nowdoc case the expected closing marker mixes tabs and spaces, which PHP rejects.'),
    'list_syntax' => Entry::extension('list_syntax'),
    'new_expression_parentheses' => Entry::formatter('Mago can keep or add parentheses around an anonymous class before member access.', php: '8.4')->needsRule(),
    'octal_notation' => Entry::builtin('explicit-octal'),
    'phpdoc_readonly_class_comment_to_keyword' => Entry::extension('phpdoc_readonly_class_comment_to_keyword', 'Subclasses must also be readonly. Check external interfaces that require a writable property. Unlike PHP-CS-Fixer, skips classes with a parent, a local subclass, a local interface declaring properties, attributes, trait uses, hooks, by-reference promotions or untyped, static or defaulted properties.', php: '8.2')->potentiallyUnsafe(),
    'random_api_migration' => Entry::extension('random_api_migration', '`random_int` ignores seeds and throws if dynamic bounds are reversed. Unlike PHP-CS-Fixer, skips reversed integer literals, one-argument `mt_rand`, named or unpacked arguments and locally shadowed names. In a reopened namespace, a later Symfony pass can remove the leading `\\` and redirect a call to a local function.')->potentiallyUnsafe(),
    'ternary_to_null_coalescing' => Entry::extension('ternary_to_null_coalescing', 'Unlike PHP-CS-Fixer, limits operands inside `isset` to simple variables, properties and offsets. Keys can include constants and strict comparisons. Skips `$GLOBALS` lookups, unpacking, PHP 8.4+ instance property access and final keys like `"2fa"`. Depending on runtime types, dynamic keys and overloaded access can make `??` return a different value, emit a warning or throw an exception. A name like `$obj->$key` can trigger fewer string conversions. With overloaded offsets or magic properties, `??` can return the fallback when the ternary returns `null`.'),
    'use_arrow_functions' => Entry::extension('use_arrow_functions', 'Arrows capture by value. Converting a nested closure can make an enclosing arrow capture extra variables. As in PHP-CS-Fixer, a bare `return;` becomes `=> null`. Unlike PHP-CS-Fixer, skips bare returns in `void` closures, constant expressions, signatures containing closures or arrows, commented captures, indirect variable reads such as `compact`, `get_defined_vars` or `${x}`, new captures in the converted closure and operators that could become part of the arrow body. The built-in `prefer-arrow-function` changes some closures PHP-CS-Fixer leaves alone, so it stays off.')->potentiallyUnsafe(),
];
