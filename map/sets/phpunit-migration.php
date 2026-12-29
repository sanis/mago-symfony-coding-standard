<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'php_unit_assert_new_names' => Entry::extension('php_unit_assert_new_names', 'Check for overridden assertions. As in PHP-CS-Fixer’s test, the directory and file renames end in `IsNotWriteable`. PHPUnit 12 spells them `IsNotWritable`.')->potentiallyUnsafe(),
    'php_unit_attributes' => Entry::extension('php_unit_attributes', 'Requires PHPUnit 10 or later. `CoversMethod` requires PHPUnit 11.1 and `CoversTrait` requires PHPUnit 11.2. As upstream, treats a name ending in `Trait` as a trait for `@covers`. Unlike PHP-CS-Fixer, preserves blocks with ambiguous or conflicting metadata, non-repeatable duplicates or class names that would resolve differently. PHP and PHPUnit requirements can use version alternatives. Extension requirements accept a name alone or a name followed by a numeric version with an optional comparison operator. Existing PHPUnit attributes prevent conversion except for duplicate cleanup. Attribute conversion runs at priority -1 (PHP-CS-Fixer uses 8) so method casing can update `@depends` first. When two renames affect the same docblock, one method may get `#[Test]` instead of the `test` prefix. A later pass of `no_empty_phpdoc` removes empty multiline blocks.'),
    'php_unit_data_provider_static' => Entry::extension('php_unit_data_provider_static', 'With `force`, providers using `$this` also become static. Calling one can fail with “Using $this when not in object context”. Unlike PHP-CS-Fixer, only reads complete local provider annotations and ignores them when the method has a PHPUnit attribute.')->potentiallyUnsafe(),
    'php_unit_dedicate_assert' => Entry::extension('php_unit_dedicate_assert', 'Unlike PHP-CS-Fixer, writes final names such as `assertIsInt` and `assertFileDoesNotExist` directly. Cases also apply `php_unit_dedicate_assert_internal_type` and `php_unit_assert_new_names`, resolving `is_long` through `no_alias_functions`. Check overrides, the evaluation order of swapped string arguments and undefined variables passed to `empty`. As upstream, leading comments on type checks can be lost. Unlike PHP-CS-Fixer, skips named or unpacked function arguments, two-argument counts, nested non-test classes and functions shadowed in the file.')->potentiallyUnsafe(),
    'php_unit_dedicate_assert_internal_type' => Entry::omitted('PHPUnit 9 removed `assertInternalType()`.'),
    'php_unit_expectation' => Entry::omitted('PHPUnit 6 removed `setExpectedException()`.'),
    'php_unit_mock' => Entry::omitted('PHPUnit 6 removed `getMock()`.'),
    'php_unit_namespaced' => Entry::omitted('PHPUnit 6 removed `PHPUnit_Framework_TestCase`.'),
    'php_unit_no_expectation_annotation' => Entry::omitted('PHPUnit 9 removed `@expectedException`.'),
];
