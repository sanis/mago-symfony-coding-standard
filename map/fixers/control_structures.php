<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'braces_position' => Entry::formatter(),
    'control_structure_braces' => Entry::reports('block-statement'),
    'control_structure_continuation_position' => Entry::formatter(),
    'elseif' => Entry::planned(),
    'empty_loop_body' => Entry::planned(),
    'empty_loop_condition' => Entry::planned(),
    'include' => Entry::formatter(),
    'no_alternative_syntax' => Entry::reports('no-alternative-syntax'),
    'no_empty_statement' => Entry::builtin('no-noop')->needsRule(),
    'no_unneeded_braces' => Entry::formatter()->needsRule(),
    'no_unneeded_control_parentheses' => Entry::formatter(),
    'no_useless_else' => Entry::planned('Mago\'s `no-redundant-else` moves a function or class declared in the `else` up a level, where PHP declares it before the condition is checked, so it stays off.'),
    'no_useless_return' => Entry::planned(),
    'single_line_throw' => Entry::formatter('The formatter joins no lines of a `throw` on its own.')->needsRule(),
    'switch_case_semicolon_to_colon' => Entry::builtin('deprecated-switch-semicolon', '', '8.5'),
    'switch_case_space' => Entry::formatter(),
    'switch_continue_to_break' => Entry::builtin('switch-continue-to-break'),
    'yoda_style' => Entry::planned('Mago\'s `yoda-conditions` also swaps comparisons with a function call, which can change the order of evaluation, so it stays off.'),
];
