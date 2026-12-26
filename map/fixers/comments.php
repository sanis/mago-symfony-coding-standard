<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'no_break_comment' => Entry::extension('no_break_comment', 'Unlike PHP-CS-Fixer, leaves the cases of an enum alone, and passes over an `if` with all its branches, a loop, a `switch` or an anonymous class to where it really ends, braces or not, so that nothing after it is missed. A case where that end is not certain, as with a label in place of a body, stays as it is.'),
    'no_empty_comment' => Entry::builtin('no-empty-comment'),
    'no_trailing_whitespace_in_comment' => Entry::formatter(),
    'single_line_comment_spacing' => Entry::extension('single_line_comment_spacing'),
    'single_line_comment_style' => Entry::extension('single_line_comment_style', 'Unlike PHP-CS-Fixer, leaves a `#` comment that stands right after a `/`, as `//` would take that `/` into the comment.'),
];
