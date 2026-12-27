<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'backtick_to_shell_exec' => Entry::extension('backtick_to_shell_exec', 'Unlike PHP-CS-Fixer, leaves the command alone where `shell_exec` names another function, and writes `shell_exec("$b")`, not `shell_exec($b)`, for a command that is only a variable, as backticks make a string of it.'),
    'echo_tag_syntax' => Entry::extension('echo_tag_syntax'),
    'no_binary_string' => Entry::builtin('no-redundant-binary-string-prefix'),
    'no_mixed_echo_print' => Entry::extension('no_mixed_echo_print', 'Unlike PHP-CS-Fixer, changes only a `print` that is a whole statement, as `echo` cannot stand in `for (;; print 1)` or before `or`.'),
    'simple_to_complex_string_variable' => Entry::extension('simple_to_complex_string_variable', 'Unlike PHP-CS-Fixer, also escapes a `$` that follows an escaped backslash.'),
    'single_quote' => Entry::extension('single_quote'),
    'string_length_to_empty' => Entry::extension('string_length_to_empty', 'Unlike PHP-CS-Fixer, leaves a comparison that another operator would split, as in `(int) strlen($a) > 0`, and keeps the parentheses around an `is_null()` argument, which `is_null` needs. As PHP-CS-Fixer, changes the result where the argument of `strlen()` is `null`, `false` or an object whose string is empty. Unlike it, leaves a call assigned or returned by reference, or cloned.')->potentiallyUnsafe(),
    'string_line_ending' => Entry::extension('string_line_ending', 'Unlike PHP-CS-Fixer, leaves form feeds, vertical tabs, U+0085, U+2028 and U+2029, which it replaces with a line feed.')->potentiallyUnsafe(),
];
