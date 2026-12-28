<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'php_unit_assert_new_names' => Entry::extension('php_unit_assert_new_names', 'Check for overridden assertions. As in PHP-CS-Fixer’s test, the directory and file renames end in `IsNotWriteable`. PHPUnit 12 spells them `IsNotWritable`.')->potentiallyUnsafe(),
    'php_unit_attributes' => Entry::extension('php_unit_attributes', 'Requires PHPUnit 10 or later. As upstream, treats a name ending in `Trait` as a trait for `@covers` and gives existing attributes precedence. Unlike PHP-CS-Fixer, leaves a block alone if conversion would lose metadata, repeat a non-repeatable attribute or change how a class name resolves. A later pass of `no_empty_phpdoc` removes empty multiline blocks.'),
    'php_unit_data_provider_static' => Entry::extension('php_unit_data_provider_static', 'With `force`, providers using `$this` also become static. Calling one can fail with “Using $this when not in object context”.')->potentiallyUnsafe(),
    'php_unit_dedicate_assert' => Entry::extension('php_unit_dedicate_assert', 'Writes the final assertion, e.g. `assertIsInt`, directly. Cases include the result of `php_unit_dedicate_assert_internal_type` and resolve `is_long` through `no_alias_functions`. Check overrides, the evaluation order of swapped string arguments and undefined variables passed to `empty`. As upstream, leading comments on type checks can be lost. Unlike PHP-CS-Fixer, skips named or unpacked function arguments and two-argument counts, nested non-test classes and locally shadowed functions.')->potentiallyUnsafe(),
    'php_unit_dedicate_assert_internal_type' => Entry::omitted('PHPUnit 9 removed `assertInternalType()`.'),
    'php_unit_expectation' => Entry::omitted('PHPUnit 6 removed `setExpectedException()`.'),
    'php_unit_mock' => Entry::omitted('PHPUnit 6 removed `getMock()`.'),
    'php_unit_namespaced' => Entry::omitted('PHPUnit 6 removed `PHPUnit_Framework_TestCase`.'),
    'php_unit_no_expectation_annotation' => Entry::omitted('PHPUnit 9 removed `@expectedException`.'),
];
