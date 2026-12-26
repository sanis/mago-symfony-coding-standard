<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'no_break_comment' => Entry::extension('no_break_comment', 'Unlike PHP-CS-Fixer, leaves the cases of an enum alone, and does not skip the statement after an empty loop.'),
    'no_empty_comment' => Entry::builtin('no-empty-comment'),
    'no_trailing_whitespace_in_comment' => Entry::formatter(),
    'single_line_comment_spacing' => Entry::extension('single_line_comment_spacing'),
    'single_line_comment_style' => Entry::extension('single_line_comment_style', 'Unlike PHP-CS-Fixer, leaves a `#` comment that stands right after a `/`, as `//` would take that `/` into the comment.'),
];
