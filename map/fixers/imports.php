<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'blank_line_between_import_groups' => Entry::formatter(),
    'clean_namespace' => Entry::impossible('Spaces inside a namespaced name do not parse on PHP 8.'),
    'fully_qualified_strict_types' => Entry::extension('fully_qualified_strict_types', 'Unlike PHP-CS-Fixer, keeps the backslash of a name `global_namespace_import` writes that way, so that the two do not undo each other, and writes no name that would start with `namespace\\`.'),
    'global_namespace_import' => Entry::extension('global_namespace_import'),
    'no_leading_import_slash' => Entry::extension('no_leading_import_slash'),
    'no_leading_namespace_whitespace' => Entry::formatter(),
    'no_unneeded_import_alias' => Entry::extension('no_unneeded_import_alias'),
    'no_unused_imports' => Entry::extension('no_unused_imports', 'Unlike PHP-CS-Fixer, reads the `function` or `const` of each name in a group, so that a used one stays.'),
    'ordered_imports' => Entry::extension('ordered_imports', 'Unlike PHP-CS-Fixer, leaves imports alone where sorting would not parse or would import something else, and where a comment follows the `}` of a group.'),
    'single_import_per_statement' => Entry::extension('single_import_per_statement', 'Unlike PHP-CS-Fixer, leaves imports alone where splitting them would give code that does not parse or imports something else.'),
    'single_line_after_imports' => Entry::extension('single_line_after_imports'),
];
