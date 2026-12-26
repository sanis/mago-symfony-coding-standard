<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'align_multiline_comment' => Entry::formatter(),
    'general_phpdoc_tag_rename' => Entry::extension('general_phpdoc_tag_rename'),
    'no_blank_lines_after_phpdoc' => Entry::extension(
        'no_blank_lines_after_phpdoc',
        'Unlike PHP-CS-Fixer, it also joins a trait `use` to its docblock in an anonymous class whose arguments hold braces, such as a closure.',
    ),
    'no_empty_phpdoc' => Entry::extension(
        'no_empty_phpdoc',
        'Unlike PHP-CS-Fixer, it leaves a space when removing the docblock would join two words. The built-in `no-empty-comment`, which stays on for other comments, reports an empty docblock as well.',
    ),
    'no_superfluous_phpdoc_tags' => Entry::extension(
        'no_superfluous_phpdoc_tags',
        'Unlike PHP-CS-Fixer, it resolves classes in group and comma-separated imports; reads the native type of a constructor parameter marked `final`, or `readonly` with a set visibility; checks the docblock of a promoted property declared `public`, `protected` or `private`; and counts a parameter in a comment right after the `)` as declared.',
    ),
    'phpdoc_align' => Entry::planned(),
    'phpdoc_annotation_without_dot' => Entry::extension('phpdoc_annotation_without_dot'),
    'phpdoc_indent' => Entry::formatter(),
    'phpdoc_inline_tag_normalizer' => Entry::extension('phpdoc_inline_tag_normalizer'),
    'phpdoc_no_access' => Entry::extension(
        'phpdoc_no_access',
        'Unlike PHP-CS-Fixer, it leaves a space when removing a docblock left empty would join two words.',
    ),
    'phpdoc_no_alias_tag' => Entry::extension('phpdoc_no_alias_tag'),
    'phpdoc_no_package' => Entry::extension(
        'phpdoc_no_package',
        'Unlike PHP-CS-Fixer, it leaves a space when removing a docblock left empty would join two words.',
    ),
    'phpdoc_no_useless_inheritdoc' => Entry::extension('phpdoc_no_useless_inheritdoc'),
    'phpdoc_order' => Entry::extension('phpdoc_order'),
    'phpdoc_return_self_reference' => Entry::extension(
        'phpdoc_return_self_reference',
        'Unlike PHP-CS-Fixer, it also fixes the methods of an anonymous class whose arguments hold braces, such as a closure.',
    ),
    'phpdoc_scalar' => Entry::planned(),
    'phpdoc_separation' => Entry::extension('phpdoc_separation'),
    'phpdoc_single_line_var_spacing' => Entry::formatter()->needsRule(),
    'phpdoc_summary' => Entry::planned(),
    'phpdoc_tag_type' => Entry::extension('phpdoc_tag_type'),
    'phpdoc_to_comment' => Entry::planned(),
    'phpdoc_trim' => Entry::planned(),
    'phpdoc_trim_consecutive_blank_line_separation' => Entry::planned(),
    'phpdoc_types' => Entry::planned(),
    'phpdoc_types_order' => Entry::planned(),
    'phpdoc_var_annotation_correct_order' => Entry::planned(),
    'phpdoc_var_without_name' => Entry::planned(),
];
