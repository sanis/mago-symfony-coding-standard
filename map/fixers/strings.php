<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'backtick_to_shell_exec' => Entry::reports('deprecated-shell-execute-string', '', '8.5'),
    'echo_tag_syntax' => Entry::planned(),
    'no_binary_string' => Entry::builtin('no-redundant-binary-string-prefix'),
    'no_mixed_echo_print' => Entry::planned(),
    'simple_to_complex_string_variable' => Entry::planned('Mago\'s `braced-string-interpolation` also braces `"$name"`, which Symfony leaves as it is, so it stays off.'),
    'single_quote' => Entry::formatter()->needsRule(),
    'string_length_to_empty' => Entry::extension('string_length_to_empty', 'Unlike PHP-CS-Fixer, leaves a comparison that another operator would split, as in `(int) strlen($a) > 0`, and keeps the parentheses around an `is_null()` argument, which `is_null` needs. As PHP-CS-Fixer, changes the result where the argument of `strlen()` is `null`, `false` or an object whose string is empty.')->potentiallyUnsafe(),
    'string_line_ending' => Entry::formatter()->needsRule(),
];
