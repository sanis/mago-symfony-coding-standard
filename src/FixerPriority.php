<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony;

/**
 * Registration order for rules whose fixes overlap.
 *
 * Mago keeps the fix of the rule registered first, so we register rules from
 * highest priority down. We generally follow PHP-CS-Fixer's priorities.
 * Each pass runs the rules again, so a rule must also handle what later
 * rules left behind.
 */
final class FixerPriority
{
    private const PRIORITIES = [
        'no_useless_sprintf' => 42,
        'dir_constant' => 40,
        'implode_call' => 37,
        'combine_nested_dirname' => 35,
        'use_arrow_functions' => 32,
        // Identify the project's header before any rule can reword it as PHPDoc.
        'header_comment' => 26,
        'phpdoc_to_comment' => 25,
        'phpdoc_annotation_without_dot' => 17,
        'phpdoc_types' => 16,
        'phpdoc_scalar' => 15,
        'general_phpdoc_tag_rename' => 11,
        'phpdoc_no_alias_tag' => 11,
        // Run before tag removal so those fixes know whether to remove emptied blocks.
        'no_empty_phpdoc' => 11,
        'single_quote' => 10,
        'php_unit_test_annotation' => 10,
        'phpdoc_no_access' => 10,
        'phpdoc_no_package' => 10,
        'phpdoc_return_self_reference' => 10,
        'fully_qualified_strict_types' => 7,
        'no_superfluous_phpdoc_tags' => 6,
        'phpdoc_no_useless_inheritdoc' => 6,
        'no_useless_concat_operator' => 5,
        'phpdoc_readonly_class_comment_to_keyword' => 4,
        'list_syntax' => 2,
        'no_empty_comment' => 2,
        'no_unneeded_import_alias' => 1,
        'single_import_per_statement' => 1,
        'global_namespace_import' => 0,
        'ternary_to_null_coalescing' => 0,
        'assign_null_coalescing_to_coalesce_equal' => -1,
        'php_unit_attributes' => -1,
        'phpdoc_order' => -2,
        'phpdoc_separation' => -3,
        'phpdoc_trim' => -5,
        'php_unit_dedicate_assert' => -9,
        'php_unit_fqcn_annotation' => -9,
        'php_unit_assert_new_names' => -10,
        'no_unused_imports' => -10,
        'phpdoc_single_line_var_spacing' => -10,
        'single_line_after_imports' => -11,
        'no_blank_lines_after_phpdoc' => -20,
        'no_leading_import_slash' => -20,
        'ordered_imports' => -30,
        'phpdoc_trim_consecutive_blank_line_separation' => -41,
        'phpdoc_align' => -42,
    ];

    private function __construct()
    {
    }

    /** When a header is configured, remove strict_types before choosing the comment to replace. */
    public static function withHeader(string $code): int
    {
        return 'symfony/declare_strict_types' === $code ? self::PRIORITIES['header_comment'] + 1 : self::of($code);
    }

    /** @param string $code a rule's code, `symfony/` and the PHP-CS-Fixer name */
    public static function of(string $code): int
    {
        return self::PRIORITIES[substr($code, strlen('symfony/'))] ?? 0;
    }
}
