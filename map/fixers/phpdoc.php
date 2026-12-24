<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'align_multiline_comment' => Entry::formatter(),
    'general_phpdoc_tag_rename' => Entry::planned(),
    'no_blank_lines_after_phpdoc' => Entry::planned(),
    'no_empty_phpdoc' => Entry::planned(),
    'no_superfluous_phpdoc_tags' => Entry::extension(
        'no_superfluous_phpdoc_tags',
        'Unlike PHP-CS-Fixer, resolves group imports and reads the type of `final` promoted properties.',
    ),
    'phpdoc_align' => Entry::planned(),
    'phpdoc_annotation_without_dot' => Entry::planned(),
    'phpdoc_indent' => Entry::formatter(),
    'phpdoc_inline_tag_normalizer' => Entry::planned(),
    'phpdoc_no_access' => Entry::planned(),
    'phpdoc_no_alias_tag' => Entry::planned(),
    'phpdoc_no_package' => Entry::planned(),
    'phpdoc_no_useless_inheritdoc' => Entry::planned(),
    'phpdoc_order' => Entry::extension('phpdoc_order'),
    'phpdoc_return_self_reference' => Entry::planned(),
    'phpdoc_scalar' => Entry::planned(),
    'phpdoc_separation' => Entry::extension('phpdoc_separation'),
    'phpdoc_single_line_var_spacing' => Entry::formatter()->needsRule(),
    'phpdoc_summary' => Entry::planned(),
    'phpdoc_tag_type' => Entry::planned(),
    'phpdoc_to_comment' => Entry::planned(),
    'phpdoc_trim' => Entry::planned(),
    'phpdoc_trim_consecutive_blank_line_separation' => Entry::planned(),
    'phpdoc_types' => Entry::planned(),
    'phpdoc_types_order' => Entry::planned(),
    'phpdoc_var_annotation_correct_order' => Entry::planned(),
    'phpdoc_var_without_name' => Entry::planned(),
];
