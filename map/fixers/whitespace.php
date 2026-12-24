<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'array_indentation' => Entry::formatter(),
    'blank_line_after_namespace' => Entry::formatter(),
    'blank_line_after_opening_tag' => Entry::formatter(),
    'blank_line_before_statement' => Entry::formatter(),
    'blank_lines_before_namespace' => Entry::formatter(),
    'encoding' => Entry::planned('A rule has to remove a byte order mark.'),
    'full_opening_tag' => Entry::planned('Mago\'s `no-short-opening-tag` turns `<?echo` into `<?phpecho`, which does not run, so it stays off.'),
    'indentation_type' => Entry::formatter(),
    'line_ending' => Entry::formatter(),
    'linebreak_after_opening_tag' => Entry::formatter(),
    'method_argument_space' => Entry::formatter(),
    'no_closing_tag' => Entry::formatter(),
    'no_extra_blank_lines' => Entry::formatter(),
    'no_multiple_statements_per_line' => Entry::formatter(),
    'no_singleline_whitespace_before_semicolons' => Entry::formatter(),
    'no_trailing_whitespace' => Entry::formatter(),
    'no_whitespace_in_blank_line' => Entry::formatter(),
    'non_printable_character' => Entry::planned(),
    'single_blank_line_at_eof' => Entry::formatter(),
    'space_after_semicolon' => Entry::formatter(),
    'statement_indentation' => Entry::formatter(),
];
