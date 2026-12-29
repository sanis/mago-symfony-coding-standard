<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'align_multiline_comment' => Entry::formatter(),
    'general_phpdoc_tag_rename' => Entry::extension('general_phpdoc_tag_rename'),
    'no_blank_lines_after_phpdoc' => Entry::extension(
        'no_blank_lines_after_phpdoc',
        'Unlike PHP-CS-Fixer, it leaves a docblock that starts on the line of the opening tag, or after a space behind other code, as in `use X; /**` or `} /**`, where the formatter keeps the blank line or removes it itself.',
    ),
    'no_empty_phpdoc' => Entry::extension(
        'no_empty_phpdoc',
        'Unlike PHP-CS-Fixer, it leaves a space when removing the docblock would join two words, and leaves the docblock, without a report, where removing it, alone or along with other docblocks, would change the tokens around it, as in `(INT/** */)`.',
    ),
    'no_superfluous_phpdoc_tags' => Entry::extension(
        'no_superfluous_phpdoc_tags',
        'Unlike PHP-CS-Fixer, it resolves classes in group and comma-separated imports; reads the native type of a constructor parameter marked `final`, or `readonly` with a set visibility; checks the docblock of a promoted property declared `public`, `protected` or `private`; counts a parameter in a comment right after the `)` as declared; and keeps a `@var` whose `$this` type touches the end of the comment, such as `/** @var $this*/`. If removing a redundant tag such as `@var` empties a docblock on a promoted property, the rule removes the docblock in the same pass, even without `no_empty_phpdoc`.',
    ),
    'phpdoc_align' => Entry::extension('phpdoc_align'),
    'phpdoc_annotation_without_dot' => Entry::extension('phpdoc_annotation_without_dot'),
    'phpdoc_indent' => Entry::formatter(),
    'phpdoc_inline_tag_normalizer' => Entry::extension('phpdoc_inline_tag_normalizer'),
    'phpdoc_no_access' => Entry::extension(
        'phpdoc_no_access',
        'Unlike PHP-CS-Fixer, it leaves a space when removing a docblock left empty would join two words. It keeps that docblock, without a report, where the code would read as other tokens without it, or without it and other docblocks, such as a cast.',
    ),
    'phpdoc_no_alias_tag' => Entry::extension('phpdoc_no_alias_tag'),
    'phpdoc_no_package' => Entry::extension(
        'phpdoc_no_package',
        'Unlike PHP-CS-Fixer, it leaves a space when removing a docblock left empty would join two words. It keeps that docblock, without a report, where the code would read as other tokens without it, or without it and other docblocks, such as a cast.',
    ),
    'phpdoc_no_useless_inheritdoc' => Entry::extension('phpdoc_no_useless_inheritdoc', 'Unlike PHP-CS-Fixer, leaves the docblocks of an anonymous class whose constructor arguments hold a brace, as in `new class($a->{\'b\'}) {}`.'),
    'phpdoc_order' => Entry::extension('phpdoc_order'),
    'phpdoc_return_self_reference' => Entry::extension(
        'phpdoc_return_self_reference',
        'Unlike PHP-CS-Fixer, it also fixes the methods of an anonymous class whose arguments hold braces, such as a closure. It also keeps a literal type as written, where PHP-CS-Fixer drops a `$1` and halves a double backslash.',
    ),
    'phpdoc_scalar' => Entry::extension(
        'phpdoc_scalar',
        'Unlike PHP-CS-Fixer, which stops with an error, it leaves a text that only looks like a type as it is, such as `@return Covariant mapper`. It also keeps a literal type as written, where PHP-CS-Fixer drops a `$1` and halves a double backslash.',
    ),
    'phpdoc_separation' => Entry::extension('phpdoc_separation'),
    'phpdoc_single_line_var_spacing' => Entry::extension('phpdoc_single_line_var_spacing'),
    'phpdoc_summary' => Entry::extension('phpdoc_summary'),
    'phpdoc_tag_type' => Entry::extension('phpdoc_tag_type'),
    'phpdoc_to_comment' => Entry::extension('phpdoc_to_comment'),
    'phpdoc_trim' => Entry::extension('phpdoc_trim'),
    'phpdoc_trim_consecutive_blank_line_separation' => Entry::extension('phpdoc_trim_consecutive_blank_line_separation'),
    'phpdoc_types' => Entry::extension(
        'phpdoc_types',
        'Unlike PHP-CS-Fixer, which stops with an error, it leaves a text that only looks like a type as it is, such as `@return Covariant mapper`. It also keeps a literal type as written, where PHP-CS-Fixer drops a `$1` and halves a double backslash.',
    ),
    'phpdoc_types_order' => Entry::extension(
        'phpdoc_types_order',
        'Unlike PHP-CS-Fixer, which stops with an error, it leaves a text that only looks like a type as it is, such as `@return Covariant mapper`. It also keeps a literal type as written, where PHP-CS-Fixer drops a `$1` and halves a double backslash.',
    ),
    'phpdoc_var_annotation_correct_order' => Entry::extension(
        'phpdoc_var_annotation_correct_order',
        'Unlike PHP-CS-Fixer, it never takes white space for the type, such as after `@var $this` with a trailing space or with two spaces before a name.',
    ),
    'phpdoc_var_without_name' => Entry::extension('phpdoc_var_without_name'),
];
