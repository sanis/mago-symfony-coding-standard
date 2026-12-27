<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'no_break_comment' => Entry::extension('no_break_comment', 'Unlike PHP-CS-Fixer, leaves the cases of an enum alone, and passes over an `if` with all its branches, a loop, a `switch` or an anonymous class to where it really ends, braces or not, so that nothing after it is missed. A case where that end is not certain, as with a label in place of a body, stays as it is. So does one with an `exit` or `die` that does not start a statement, as in `$a or exit;`, or with a ternary other than `?:`, a closure or an arrow function outside brackets in its own `case` expression, and one that declares an `enum`, `interface` or `trait` directly in its body. The `:` that ends that expression is looked for past brackets and `?:`, as in `case f(x: 1):`. Also unlike PHP-CS-Fixer, adds the comment after a case that declares a `class`.'),
    'no_empty_comment' => Entry::extension('no_empty_comment', 'Unlike PHP-CS-Fixer, leaves an empty comment, and does not report it, where removing it would change the tokens around it, as in `return/**/1` or `(INT/**/)`.'),
    'no_trailing_whitespace_in_comment' => Entry::formatter(),
    'single_line_comment_spacing' => Entry::extension('single_line_comment_spacing'),
    'single_line_comment_style' => Entry::extension('single_line_comment_style', 'Unlike PHP-CS-Fixer, leaves a `#` comment that stands right after a `/`, as `//` would take that `/` into the comment.'),
];
