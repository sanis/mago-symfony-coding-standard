<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'combine_nested_dirname' => Entry::extension('combine_nested_dirname', 'Unlike PHP-CS-Fixer, combines only levels written as plain decimal numbers, so not `010` or `0x2`, and leaves named arguments.')->potentiallyUnsafe(),
    'dir_constant' => Entry::extension('dir_constant', 'Unlike PHP-CS-Fixer, leaves an argument that is more than `__FILE__`, such as `__FILE__.__FILE__`, and a call that is used further or assigned by reference.')->potentiallyUnsafe(),
    'ereg_to_preg' => Entry::extension('ereg_to_preg', 'Unlike PHP-CS-Fixer, leaves a call with a named or unpacked argument, and one where the new name would reach a namespace\'s own function or an import, or where the file declares either name as a global function.')->potentiallyUnsafe(),
    'error_suppression' => Entry::extension('error_suppression', 'Unlike PHP-CS-Fixer, adds `@` only where the last of two or more arguments is `E_USER_DEPRECATED` itself, not, say, a ternary that ends in it. It leaves a call assigned by reference.')->potentiallyUnsafe(),
    'fopen_flag_order' => Entry::extension('fopen_flag_order', 'Unlike PHP-CS-Fixer, leaves a mode that sorting would start with `e`, as `we` would become `ew`.')->potentiallyUnsafe(),
    'fopen_flags' => Entry::extension('fopen_flags', 'Unlike PHP-CS-Fixer, leaves a mode of `b` and `t` alone, which would become empty.')->potentiallyUnsafe(),
    'function_to_constant' => Entry::extension('function_to_constant', 'Unlike PHP-CS-Fixer, leaves a call that is used further or assigned by reference, as in `get_class()::X` or `&pi()`, one whose constant the file declares or imports under the same name, and one directly in a named function outside classes, where `self` and `static` do not compile.')->potentiallyUnsafe(),
    'get_class_to_class_keyword' => Entry::extension('get_class_to_class_keyword', 'Unlike PHP-CS-Fixer, leaves a call assigned by reference, and one that is used further, as `get_class($a)()` would become a call of a static method.')->potentiallyUnsafe(),
    'implode_call' => Entry::extension('implode_call', 'Unlike PHP-CS-Fixer, swaps only when the second argument is one string, and leaves named and unpacked arguments.')->potentiallyUnsafe(),
    'increment_style' => Entry::builtin('prefer-pre-increment'),
    'is_null' => Entry::extension('is_null', 'Unlike PHP-CS-Fixer, adds parentheses where another operator would split the comparison, and keeps those of an argument that binds no tighter than `===` or that `string_length_to_empty` turns into such a comparison.')->potentiallyUnsafe(),
    'lambda_not_used_import' => Entry::extension('lambda_not_used_import', 'Unlike PHP-CS-Fixer, keeps the imports of a closure that calls `get_defined_vars()`.'),
    'logical_operators' => Entry::extension('logical_operators', 'Unlike PHP-CS-Fixer, leaves `and` and `or` that share an expression with an assignment, a ternary, `??`, `print`, `yield`, `include` or an arrow function, as in `$a = f() or die()`, and those whose operands `||` or `xor` would then group differently. An assignment, `print`, `yield`, `include` or arrow function that is the whole last operand, as in `$a and $b = f()`, does not count.')->potentiallyUnsafe(),
    'long_to_shorthand_operator' => Entry::extension('long_to_shorthand_operator', 'As PHP-CS-Fixer, rewrites `$s[0] = $s[0] + 1`, which is a fatal error where `$s` is a string. Unlike PHP-CS-Fixer, leaves a target that holds a call, backticks, `++`, `--` or an assignment, and `&`, `|` and `^` of an offset with a quoted string.')->potentiallyUnsafe(),
    'modernize_strpos' => Entry::extension('modernize_strpos', 'Unlike PHP-CS-Fixer, leaves a call where the new name would reach a namespace\'s own function or an import, where the file declares either name as a global function, where another operator would split the comparison, as in `(int) strpos($a, $b) === 0`, where `false` is a constant or property, as in `Flag::FALSE`, or where an argument is unpacked and may hold an `$offset`.')->potentiallyUnsafe(),
    'modernize_types_casting' => Entry::extension('modernize_types_casting', 'Unlike PHP-CS-Fixer with this rule alone, puts a cast that is the base of `pow()` in parentheses, as in `pow(((int) $a), 2)`, which `pow_to_exponentiation` needs, and one before a member or a call, as in `((string) $a)->length`.')->potentiallyUnsafe(),
    'native_constant_invocation' => Entry::extension('native_constant_invocation', 'The constants are those of the PHP that runs Mago. As PHP-CS-Fixer, adds `\\` also where the namespace declares a constant of the same name. Unlike PHP-CS-Fixer, leaves a constant imported through a group `use`.')->potentiallyUnsafe(),
    'native_function_invocation' => Entry::extension('native_function_invocation', 'Unlike PHP-CS-Fixer, keeps a `\\` without which the name would reach a namespace\'s own function or an import.')->potentiallyUnsafe(),
    'no_alias_functions' => Entry::extension('no_alias_functions', 'Unlike PHP-CS-Fixer, leaves an alias where the new name would reach a namespace\'s own function or an import, or where the file declares either name as a global function.')->potentiallyUnsafe(),
    'no_alias_language_construct_call' => Entry::extension('no_alias_language_construct_call'),
    'no_homoglyph_names' => Entry::extension('no_homoglyph_names', 'Unlike PHP-CS-Fixer, leaves a name that `"${name}"` reads. A name whose ASCII spelling the file has already is reported without a fix, as renaming could merge two, and a person decides. Unlike PHP-CS-Fixer, also renames the name of a named argument, as it does the parameter it names.')->potentiallyUnsafe(),
    'no_unreachable_default_argument_value' => Entry::extension('no_unreachable_default_argument_value')->potentiallyUnsafe(),
    'no_useless_concat_operator' => Entry::extension('no_useless_concat_operator', 'Unlike PHP-CS-Fixer, leaves strings where another operator takes one of them, as in `$a + \'b\'.\'c\'`, and where joining them would read a variable or an escape sequence neither holds.'),
    'no_useless_nullsafe_operator' => Entry::extension('no_useless_nullsafe_operator'),
    'no_useless_sprintf' => Entry::extension('no_useless_sprintf', 'Unlike PHP-CS-Fixer, leaves a format written with a `%`, a named argument and a call that is used further or assigned by reference, and keeps the parentheses of an expression next to another operator.')->potentiallyUnsafe(),
    'pow_to_exponentiation' => Entry::extension('pow_to_exponentiation', 'Unlike PHP-CS-Fixer, puts the result in parentheses before another `**`, an offset, a member or a call, and an `is_null()` operand in parentheses, which `is_null` needs.')->potentiallyUnsafe(),
    'semicolon_after_instruction' => Entry::extension('semicolon_after_instruction'),
    'set_type_to_cast' => Entry::extension('set_type_to_cast', 'Unlike PHP-CS-Fixer, rewrites a call only when `;`, a closing tag or the end of the file follows, so not `settype(...) or ...`, and leaves one in a `for` header.')->potentiallyUnsafe(),
    'standardize_increment' => Entry::extension('standardize_increment', 'As PHP-CS-Fixer, writes `--$a` for `$a -= 1`, which leaves a `null` as it is, and `++` or `--` leave a boolean too. Unlike PHP-CS-Fixer, puts the operator before the whole assigned expression, as in `++foo()->a`.'),
    'standardize_not_equals' => Entry::extension('standardize_not_equals'),
    'static_lambda' => Entry::extension('static_lambda', 'Unlike PHP-CS-Fixer, also leaves a closure that calls, through `self::`, `static::` or the class\'s own name, an instance method the class itself declares, and one that is bound to an object where it stands or passed to `Closure::bind()` by name. An inherited or trait instance method called that way fails at runtime, as with PHP-CS-Fixer.')->potentiallyUnsafe(),
    'ternary_to_elvis_operator' => Entry::extension('ternary_to_elvis_operator')->potentiallyUnsafe(),
];
