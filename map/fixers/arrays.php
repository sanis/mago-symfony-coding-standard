<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'array_push' => Entry::extension('array_push', 'Unlike PHP-CS-Fixer, leaves a call in a `for` header, and one whose first argument `[]` cannot follow: a literal, a constant, a first-class callable or an expression in parentheses. As PHP-CS-Fixer, appends to the result of any other call, as in `foo()[] = 1`.')->potentiallyUnsafe(),
    'array_syntax' => Entry::builtin('array-style'),
    'no_trailing_comma_in_singleline' => Entry::formatter(),
    'no_whitespace_before_comma_in_array' => Entry::formatter(),
    'normalize_index_brace' => Entry::impossible('Curly brace offsets (`$a{0}`) do not parse on PHP 8.'),
    'trailing_comma_in_multiline' => Entry::formatter(),
    'trim_array_spaces' => Entry::extension('trim_array_spaces'),
    'whitespace_after_comma_in_array' => Entry::formatter(),
];
