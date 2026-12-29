<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'assign_null_coalescing_to_coalesce_equal' => Entry::extension('assign_null_coalescing_to_coalesce_equal', 'Unlike PHP-CS-Fixer, limits assignment targets to simple variables, properties and offsets. Keys can include constants and strict comparisons. Skips `$GLOBALS` lookups and unpacking. On PHP 8.4+, both `??=` and `??` fixes skip dynamic property names like `$obj->$key` and any property name with a hook declared anywhere in the file. A name like `${C::$key}` can trigger fewer string conversions. With overloaded offsets, magic properties or hooks declared elsewhere, `??=` can skip a write.'),
    'heredoc_indentation' => Entry::formatter('In one nowdoc case the expected closing marker mixes tabs and spaces, which PHP rejects.'),
    'list_syntax' => Entry::extension('list_syntax'),
    'new_expression_parentheses' => Entry::formatter('Mago can keep or add parentheses around an anonymous class before member access.', php: '8.4')->needsRule(),
    'octal_notation' => Entry::builtin('explicit-octal'),
    'phpdoc_readonly_class_comment_to_keyword' => Entry::extension('phpdoc_readonly_class_comment_to_keyword', 'Subclasses must also be readonly. Check external interfaces that require a writable property. Unlike PHP-CS-Fixer, skips classes with a parent, a local subclass, a local interface declaring properties, attributes, trait uses, hooks, by-reference promotions or untyped, static or defaulted properties.', php: '8.2')->potentiallyUnsafe(),
    'random_api_migration' => Entry::extension('random_api_migration', '`random_int` ignores seeds and throws if dynamic bounds are reversed. Unlike PHP-CS-Fixer, skips reversed integer literals, one-argument `mt_rand`, named or unpacked arguments and locally shadowed names. Skips qualified replacements that could lose their global binding in a reopened namespace.')->potentiallyUnsafe(),
    'ternary_to_null_coalescing' => Entry::extension('ternary_to_null_coalescing', 'Unlike PHP-CS-Fixer, limits operands inside `isset` to simple variables, properties and offsets. Keys can include constants and strict comparisons. Skips `$GLOBALS` lookups, unpacking and final keys like `"2fa"`. See the `??=` rule above for the PHP 8.4+ property checks. Depending on runtime types, dynamic keys and overloaded access can make `??` return a different value, emit a warning or throw an exception. A name like `$obj->$key` can trigger fewer string conversions. With overloaded offsets, magic properties or hooks declared elsewhere, `??` can return the fallback when the ternary returns `null`.'),
    'use_arrow_functions' => Entry::extension('use_arrow_functions', 'Arrows capture by value. For PHP targets below 8.6, skips closures inside arrows to avoid adding captures to the enclosing arrow. As in PHP-CS-Fixer, a bare `return;` becomes `=> null`. Unlike PHP-CS-Fixer, skips bare returns in `void` closures, constant expressions, signatures containing closures or arrows, commented captures, indirect variable reads such as `compact`, `get_defined_vars` or `${x}`, new captures in the converted closure and operators that could become part of the arrow body. The built-in `prefer-arrow-function` changes some closures PHP-CS-Fixer leaves alone, so it stays off.')->potentiallyUnsafe(),
];
