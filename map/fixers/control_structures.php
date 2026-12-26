<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'braces_position' => Entry::formatter(),
    'control_structure_braces' => Entry::extension('control_structure_braces', 'Unlike PHP-CS-Fixer, leaves a statement with a label in place of a body, such as `if ($a) l: f();`, where `f()` always runs, and does not take a loop after `do ... while (...);` into the body around it. A body that starts with `(` after `else` or `do`, as in `else ($b)->run();` or `else (g());`, gets no braces and no report, although Symfony wants them. The same goes for one that ends in `?>` before `else`, `elseif` or the `while` of a `do`, and for one with no `;` whose line comment runs up to `?>`, as in `if ($a) f() // c ?>`.'),
    'control_structure_continuation_position' => Entry::formatter(),
    'elseif' => Entry::extension('elseif', 'Unlike PHP-CS-Fixer, keeps an `else if` with a comment right after the `else`, which it would delete.'),
    'empty_loop_body' => Entry::extension('empty_loop_body', 'Unlike PHP-CS-Fixer, keeps the `;` of a `do` without braces, which it would turn into a parse error.'),
    'empty_loop_condition' => Entry::extension('empty_loop_condition', 'Unlike PHP-CS-Fixer, keeps `for (;;):`, which it would turn into a parse error, a `do` loop that no `;` ends, and a loop with a line comment in what would be replaced.'),
    'include' => Entry::formatter(),
    'no_alternative_syntax' => Entry::extension('no_alternative_syntax', 'Unlike PHP-CS-Fixer, keeps an `if` whose braces would take the `else` of an `if` around it.'),
    'no_empty_statement' => Entry::extension('no_empty_statement', 'Unlike PHP-CS-Fixer, keeps a `set;` hook after one such as `&get;`.'),
    'no_unneeded_braces' => Entry::extension('no_unneeded_braces', 'Unlike PHP-CS-Fixer, keeps `use A\\{function b};`, which it would turn into a parse error.'),
    'no_unneeded_control_parentheses' => Entry::formatter(),
    'no_useless_else' => Entry::extension('no_useless_else', 'Unlike PHP-CS-Fixer, keeps the `else` after `$a or exit;`, and where the whole `if` is the body of a loop or condition without braces, one that another `else` follows, and one after a loop or `switch` that has no braces around it.'),
    'no_useless_return' => Entry::extension('no_useless_return'),
    'single_line_throw' => Entry::extension(
        'single_line_throw',
        'Unlike PHP-CS-Fixer, leaves a `throw` whose line comment holds `*/`, and one that `mago format` would split again: with a closure, `match` or anonymous class whose braces are not empty, with an attribute on a closure or anonymous class or two attribute groups in a row, with one of the three in a ternary before its `:` or a closure or `match` after it, with a comment after the last argument, next to a comma in an array or on the line of the `(` of a call, with a `/** */` comment over several lines that follows no comma, or with a line wider than 1000 columns, the `print-width` of the preset, once joined. It also leaves a `throw` with a string over several lines between the `?` and the `:` of a ternary or next to a keyed item, a closure, an anonymous class or another such string, and one with a ternary and two or more keyed items, closures or anonymous classes. This list may not be complete: where `mago format` and `mago lint` still disagree on a `throw`, put its message or arguments in a variable. A `throw` inside a ternary is joined only up to the `:`.',
    )->needsRule(),
    'switch_case_semicolon_to_colon' => Entry::builtin('deprecated-switch-semicolon', '', '8.5'),
    'switch_case_space' => Entry::formatter(),
    'switch_continue_to_break' => Entry::builtin('switch-continue-to-break'),
    'yoda_style' => Entry::extension('yoda_style', 'Unlike PHP-CS-Fixer, adds a space where swapping would join two words, as in `return$a===null;`, and leaves a comparison alone when its right side is an expression such as `$a[0] + 1` or `$o->$name`, since swapping would change the order of evaluation, or starts with `include`, `require`, `print`, `yield` or `throw`, which PHP-CS-Fixer would turn into a parse error.'),
];
