<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'array_indentation' => Entry::formatter(),
    'blank_line_after_namespace' => Entry::formatter(),
    'blank_line_after_opening_tag' => Entry::formatter(),
    'blank_line_before_statement' => Entry::formatter(),
    'blank_lines_before_namespace' => Entry::finishedBy('symfony/blank_lines_before_namespace'),
    'encoding' => Entry::extension('encoding'),
    'full_opening_tag' => Entry::extension('full_opening_tag', 'Unlike PHP-CS-Fixer, leaves a file alone that would no longer parse.'),
    'indentation_type' => Entry::formatter(),
    'line_ending' => Entry::formatter(),
    'linebreak_after_opening_tag' => Entry::formatter(),
    'method_argument_space' => Entry::formatter(),
    'no_closing_tag' => Entry::finishedBy('symfony/no_closing_tag', 'If only whitespace follows a standalone closing tag, the formatter can remove both the tag and that whitespace.'),
    'no_extra_blank_lines' => Entry::formatter(),
    'no_multiple_statements_per_line' => Entry::formatter(),
    'no_singleline_whitespace_before_semicolons' => Entry::formatter(),
    'no_trailing_whitespace' => Entry::formatter(),
    'no_whitespace_in_blank_line' => Entry::formatter(),
    'non_printable_character' => Entry::extension('non_printable_character', 'Unlike PHP-CS-Fixer, keeps the value of a string, also where it has a `b` prefix or a backslash stands before the character, and leaves alone a comment or variable that would stop being one, inline HTML that would become code, and heredoc or nowdoc text that would then end early. As PHP-CS-Fixer, removes a zero-width character from a variable name, which then names another variable.')->potentiallyUnsafe(),
    'single_blank_line_at_eof' => Entry::formatter(),
    'space_after_semicolon' => Entry::formatter(),
    'statement_indentation' => Entry::formatter(),
];
