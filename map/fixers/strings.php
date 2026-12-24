<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'backtick_to_shell_exec' => Entry::reports('deprecated-shell-execute-string', '', '8.5'),
    'echo_tag_syntax' => Entry::planned(),
    'no_binary_string' => Entry::builtin('no-redundant-binary-string-prefix'),
    'no_mixed_echo_print' => Entry::planned(),
    'simple_to_complex_string_variable' => Entry::builtin('braced-string-interpolation'),
    'single_quote' => Entry::formatter(),
    'string_length_to_empty' => Entry::planned(),
    'string_line_ending' => Entry::formatter(),
];
