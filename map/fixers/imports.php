<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'blank_line_between_import_groups' => Entry::formatter(),
    'clean_namespace' => Entry::impossible('Spaces inside a namespaced name do not parse on PHP 8.'),
    'fully_qualified_strict_types' => Entry::planned('Mago\'s `no-fully-qualified-global-class-like` contradicts `global_namespace_import` and must stay off.'),
    'global_namespace_import' => Entry::planned(),
    'no_leading_import_slash' => Entry::planned(),
    'no_leading_namespace_whitespace' => Entry::formatter(),
    'no_unneeded_import_alias' => Entry::planned(),
    'no_unused_imports' => Entry::builtin('no-redundant-use'),
    'ordered_imports' => Entry::formatter(),
    'single_import_per_statement' => Entry::formatter(),
    'single_line_after_imports' => Entry::formatter(),
];
