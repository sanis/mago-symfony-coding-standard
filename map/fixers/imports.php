<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'blank_line_between_import_groups' => Entry::formatter(),
    'clean_namespace' => Entry::impossible('Spaces inside a namespaced name do not parse on PHP 8.'),
    'fully_qualified_strict_types' => Entry::extension('fully_qualified_strict_types', 'Unlike PHP-CS-Fixer, leaves a name as it is where the short one would mean another class or, in a docblock, a template or type alias, and keeps the backslash that `global_namespace_import` writes, so that the two do not undo each other. Writes no name that would start with `namespace\\`, and leaves a name after `::`, which is a member. Also unlike it, shortens a name in a file that holds nothing but the docblock.'),
    'global_namespace_import' => Entry::extension('global_namespace_import', 'Unlike PHP-CS-Fixer, adds the backslash to the type of a by-reference parameter that is variadic or of an arrow function, as in `function f(Foo &...$a)` and `fn(Foo &$a)`. Writes no backslash before a name after `->`, `?->` or `::`, which is a member, nor, in a docblock, into a variable, a quoted string or an array or object key.'),
    'no_leading_import_slash' => Entry::extension('no_leading_import_slash'),
    'no_leading_namespace_whitespace' => Entry::formatter(),
    'no_unneeded_import_alias' => Entry::extension('no_unneeded_import_alias'),
    'no_unused_imports' => Entry::extension('no_unused_imports', 'Unlike PHP-CS-Fixer, reads the `function` or `const` of each name in a group, so that a used one stays, and counts the type of a by-reference parameter as a use where that one is variadic or of an arrow function, as in `function f(Foo &...$a)` and `fn(Foo &$a)`. Removes an unused import of the file\'s own namespace once, so that its neighbours are not joined or commented out. Leaves imports alone where removing one would comment out code or another import.'),
    'ordered_imports' => Entry::extension('ordered_imports', 'Unlike PHP-CS-Fixer, leaves imports alone where sorting would not parse, would import something else or would comment out code, and where a comment follows the `}` of a group.'),
    'single_import_per_statement' => Entry::extension('single_import_per_statement', 'Unlike PHP-CS-Fixer, leaves imports alone where splitting them would give code that does not parse or imports something else, or would comment out code.'),
    'single_line_after_imports' => Entry::extension('single_line_after_imports', 'Unlike PHP-CS-Fixer, leaves an import alone that has no `;` and a line comment before its `?>`, and asks for no blank line between the last import and the end of a file with other code, or the `}` of a namespace, as the formatter removes it, and none after a docblock written against the `;` of an import, as in `use X;/**`, which the formatter moves to its own line. As PHP-CS-Fixer, asks for one at the end of a file of nothing but imports, which the formatter removes again.'),
];
