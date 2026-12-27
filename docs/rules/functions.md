# Rules: functions

Written by `composer docs` from `map/fixers/functions.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them come out exactly. "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `combine_nested_dirname` |  | done | this extension, needs `--potentially-unsafe` | 11 of 11 |  | Unlike PHP-CS-Fixer, combines only levels written as plain decimal numbers, so not `010` or `0x2`, and leaves named arguments. |
| `dir_constant` |  | done | this extension, needs `--potentially-unsafe` | 14 of 14 |  | Unlike PHP-CS-Fixer, leaves an argument that is more than `__FILE__`, such as `__FILE__.__FILE__`, and a call that is used further or assigned by reference. |
| `ereg_to_preg` |  | done | this extension, needs `--potentially-unsafe` | 16 of 16 |  | Unlike PHP-CS-Fixer, leaves a call with a named or unpacked argument, and one where the new name would reach a namespace's own function or an import, or where the file declares either name as a global function. |
| `error_suppression` |  | done | this extension, needs `--potentially-unsafe` | 8 of 8 |  | Unlike PHP-CS-Fixer, adds `@` only where the last of two or more arguments is `E_USER_DEPRECATED` itself, not, say, a ternary that ends in it. It leaves a call assigned by reference. |
| `fopen_flag_order` |  | done | this extension, needs `--potentially-unsafe` | 6 of 6 |  | Unlike PHP-CS-Fixer, leaves a mode that sorting would start with `e`, as `we` would become `ew`. |
| `fopen_flags` | `{"b_mode":false}` | done | this extension, needs `--potentially-unsafe` | 5 of 5 |  | Unlike PHP-CS-Fixer, leaves a mode of `b` and `t` alone, which would become empty. |
| `function_to_constant` |  | done | this extension, needs `--potentially-unsafe` | 18 of 18 |  | Unlike PHP-CS-Fixer, leaves a call that is used further or assigned by reference, as in `get_class()::X` or `&pi()`, one whose constant the file declares or imports under the same name, and one directly in a named function outside classes, where `self` and `static` do not compile. |
| `get_class_to_class_keyword` |  | done | this extension, needs `--potentially-unsafe` | 11 of 11 |  | Unlike PHP-CS-Fixer, leaves a call assigned by reference, and one that is used further, as `get_class($a)()` would become a call of a static method. |
| `implode_call` |  | done | this extension, needs `--potentially-unsafe` | 15 of 15 |  | Unlike PHP-CS-Fixer, swaps only when the second argument is one string, and leaves named and unpacked arguments. |
| `increment_style` |  | done | `prefer-pre-increment` | 18 of 18 |  |  |
| `is_null` |  | done | this extension, needs `--potentially-unsafe` | 47 of 47 |  | Unlike PHP-CS-Fixer, adds parentheses where another operator would split the comparison, and keeps those of an argument that binds no tighter than `===` or that `string_length_to_empty` turns into such a comparison. |
| `lambda_not_used_import` |  | done | this extension | 9 of 9 |  | Unlike PHP-CS-Fixer, keeps the imports of a closure that calls `get_defined_vars()`. |
| `logical_operators` |  | done | this extension, needs `--potentially-unsafe` | 8 of 8 |  | Unlike PHP-CS-Fixer, leaves `and` and `or` that share an expression with an assignment, a ternary, `??`, `print`, `yield`, `include` or an arrow function, as in `$a = f() or die()`, and those whose operands `\|\|` or `xor` would then group differently. An assignment, `print`, `yield`, `include` or arrow function that is the whole last operand, as in `$a and $b = f()`, does not count. |
| `long_to_shorthand_operator` |  | done | this extension, needs `--potentially-unsafe` | 61 of 61 |  | As PHP-CS-Fixer, rewrites `$s[0] = $s[0] + 1`, which is a fatal error where `$s` is a string. Unlike PHP-CS-Fixer, leaves a target that holds a call, backticks, `++`, `--` or an assignment, and `&`, `\|` and `^` of an offset with a quoted string. |
| `modernize_strpos` |  | done | this extension, needs `--potentially-unsafe` | 17 of 17 |  | Unlike PHP-CS-Fixer, leaves a call where the new name would reach a namespace's own function or an import, where the file declares either name as a global function, where another operator would split the comparison, as in `(int) strpos($a, $b) === 0`, where `false` is a constant or property, as in `Flag::FALSE`, or where an argument is unpacked and may hold an `$offset`. |
| `modernize_types_casting` |  | done | this extension, needs `--potentially-unsafe` | 20 of 20 |  | Unlike PHP-CS-Fixer with this rule alone, puts a cast that is the base of `pow()` in parentheses, as in `pow(((int) $a), 2)`, which `pow_to_exponentiation` needs, and one before a member or a call, as in `((string) $a)->length`. |
| `native_constant_invocation` | `{"strict":false}` | done | this extension, needs `--potentially-unsafe` | 17 of 17 |  | The constants are those of the PHP that runs Mago. As PHP-CS-Fixer, adds `\` also where the namespace declares a constant of the same name. Unlike PHP-CS-Fixer, leaves a constant imported through a group `use`. |
| `native_function_invocation` | `{"include":["@compiler_optimized"],"scope":"namespaced","strict":true}` | done | this extension, needs `--potentially-unsafe` | 11 of 11 |  | Unlike PHP-CS-Fixer, keeps a `\` without which the name would reach a namespace's own function or an import. |
| `no_alias_functions` |  | done | this extension, needs `--potentially-unsafe` | 241 of 241 |  | Unlike PHP-CS-Fixer, leaves an alias where the new name would reach a namespace's own function or an import, or where the file declares either name as a global function. |
| `no_alias_language_construct_call` |  | done | this extension | 3 of 3 |  |  |
| `no_homoglyph_names` |  | done | this extension, needs `--potentially-unsafe` | 17 of 17 |  | Unlike PHP-CS-Fixer, leaves a name that `"${name}"` reads. A name whose ASCII spelling the file has already is reported without a fix, as renaming could merge two, and a person decides. Unlike PHP-CS-Fixer, also renames the name of a named argument, as it does the parameter it names. |
| `no_unreachable_default_argument_value` |  | done | this extension, needs `--potentially-unsafe` | 28 of 28 |  |  |
| `no_useless_concat_operator` |  | done | this extension | 19 of 19 |  | Unlike PHP-CS-Fixer, leaves strings where another operator takes one of them, as in `$a + 'b'.'c'`, and where joining them would read a variable or an escape sequence neither holds. |
| `no_useless_nullsafe_operator` |  | done | this extension | 2 of 2 |  |  |
| `no_useless_sprintf` |  | done | this extension, needs `--potentially-unsafe` | 8 of 8 |  | Unlike PHP-CS-Fixer, leaves a format written with a `%` (strings in nested calls and array keys count too), a named argument and a call that is used further or assigned by reference, and keeps the parentheses of an expression next to another operator. |
| `pow_to_exponentiation` |  | done | this extension, needs `--potentially-unsafe` | 40 of 40 |  | Unlike PHP-CS-Fixer, puts the result in parentheses before another `**`, an offset, a member or a call, and an `is_null()` operand in parentheses, which `is_null` needs. |
| `semicolon_after_instruction` |  | done | this extension | 7 of 7 |  |  |
| `set_type_to_cast` |  | done | this extension, needs `--potentially-unsafe` | 18 of 18 |  | Unlike PHP-CS-Fixer, rewrites a call only when `;`, a closing tag or the end of the file follows, so not `settype(...) or ...`, and leaves one in a `for` header. |
| `standardize_increment` |  | done | this extension | 82 of 82 |  | As PHP-CS-Fixer, writes `--$a` for `$a -= 1`, which leaves a `null` as it is, and `++` or `--` leave a boolean too. Unlike PHP-CS-Fixer, puts the operator before the whole assigned expression, as in `++foo()->a`. |
| `standardize_not_equals` |  | done | this extension | 1 of 1 |  |  |
| `static_lambda` |  | done | this extension, needs `--potentially-unsafe` | 16 of 16 |  | Unlike PHP-CS-Fixer, also leaves a closure that calls, through `self::`, `static::` or the class's own name, an instance method the class itself declares, and one that is bound to an object where it stands or passed to `Closure::bind()` by name. An inherited or trait instance method called that way fails at runtime, as with PHP-CS-Fixer. |
| `ternary_to_elvis_operator` |  | done | this extension, needs `--potentially-unsafe` | 56 of 56 |  |  |
