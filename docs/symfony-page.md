# The Symfony coding standard page

Every requirement of <https://symfony.com/doc/current/contributing/code/standards.html>.
Written by `composer docs` from `map/symfony-page.php`.

## Structure

| Requirement | Coverage | Done by | Notes |
| --- | --- | --- | --- |
| A single space after each comma delimiter. | done | `whitespace_after_comma_in_array` (done), `method_argument_space` (done) |  |
| A single space around binary operators, except concatenation. | done | `binary_operator_spaces` (done), `concat_space` (done) |  |
| Unary operators adjacent to their variable. | done | `unary_operator_spaces` (done) |  |
| Identical comparison, unless type juggling is needed. | reported | `identity-comparison` (no exact fix) | It cannot tell when the juggling is wanted. |
| Yoda conditions when comparing a variable with an expression. | done | `yoda_style` (done) |  |
| A comma after the last item of a multi-line array. | partial | `trailing_comma_in_multiline` (partial) |  |
| A blank line before `return`, unless it is alone in its block. | partial | `blank_line_before_statement` (partial) |  |
| `return null;` for a nullable value, `return;` in a `void` function. | partial | `symfony/return_null` (no fix) | With a native return type PHP refuses the wrong form itself. Without one, only functions whose docblock or other returns show what they are. |
| No `void` return type on methods in tests. | partial | `symfony/test_void_return`, `symfony/test_helper_void_return` (no fix) | A method that overrides a `void` one must keep the type, so only two kinds are reported. `test_void_return`: test methods of classes that extend `TestCase`, `KernelTestCase` or `WebTestCase` and implement no interface, unless `#[Override]` or a `parent::` call shows that they override one; none of the about 34,000 test methods of Symfony 8.2 has `void`, though the demo application's have it. `test_helper_void_return`: private methods of tests; off in the preset, as Symfony 8.2 types 156 of them `void`. Neither rule looks at a class that uses a trait. |
| Braces around every control structure body. | partial | `control_structure_braces` (done) | No braces and no report for a labelled statement. |
| One class per file, private helper classes aside. | reported | `single-class-per-file` (no exact fix) | Mago reports helper classes too. |
| Parent class and interfaces on the line of the class name. | partial | `class_definition` (partial) |  |
| Properties before methods. | reported | `symfony/class_member_order` (no fix) | PHP-CS-Fixer's `ordered_class_elements` only orders trait imports in Symfony's set. |
| Public, then protected, then private methods; constructor, `setUp()` and `tearDown()` first. | reported | `symfony/class_member_order`, `symfony/method_visibility_order` (no fix) | `class_member_order` reports a late constructor, and in classes whose parent ends in `Test` or `TestCase` a late `setUp()` or `tearDown()`. `method_visibility_order` reports the order by visibility; it is off in the preset, as about one in five Symfony 8.2 classes with methods of several visibilities orders them otherwise. |
| Arguments on one line with the name, except promoted constructor properties, one per line. | partial | `method_argument_space` (done) | Disagreement: Symfony's set keeps arguments written over several lines (`on_multiline: ignore`). |
| Parentheses when instantiating a class. | partial | `new_with_parentheses` (partial) | Disagreement: Symfony's set removes them for anonymous classes. |
| Exception and error messages built with `sprintf()`. | partial | `symfony/exception_message_sprintf` (no fix) | A message here is that of an exception created where it is thrown: its first argument, apart from a status code, where that is written as a string, or its `message:` argument. For a class not named like one of PHP's own exceptions it has to hold a space and be the only string. Symfony's exceptions that build a longer message around their argument, or take something else first, are known. Messages assigned or returned first, made by a factory, thrown from within parentheses, as in `throw (new …)`, or passed to `trigger_error()` or `trigger_deprecation()` are not read. Off in the preset: about one in eight Symfony 8.2 messages that take a value are built otherwise. |
| No backticks in messages; names are quoted with double quotes. | partial | `symfony/exception_message_quotes` (no fix) | Messages as above. Single quotes are reported only around a value, as in `'%s'`. After an open bracket or an assignment they are taken for quoted code, so `(expected '%s')` is left alone. |
| Messages start with a capital letter and end with a dot. | partial | `symfony/exception_message_capital`, `symfony/exception_message_dot` (no fix) | Messages as above. A first word that is no plain word, such as `json_decode()`, and a value at either end are not judged. The capital is only asked for where a space follows the first word, so not in `'missing: '.$name` or `'invalid, sorry.'`. No dot is asked for where the last line of the message is itself indented, which is taken for quoted code; the indentation PHP removes from a heredoc does not count. Questions are left alone: none of the 53 in Symfony 8.2 has a dot after the question mark. On in the preset: outside its tests Symfony 8.2 follows the dot almost everywhere (29 of 5,578 messages have none). Most messages without one are in the tests (187 of 1,068 there), which nobody reads as an error. |
| `get_debug_type()`, not `::class`, for class names in messages. | partial | `symfony/exception_message_debug_type` (no fix) | Messages as above, so deprecation messages are not read. `Foo::class`, `self::class` and `static::class` name a class without an object and are left alone. A `::class` in a `sprintf()` inside another, or in an arm of a `match`, is not found. Off in the preset: outside tests, 44 Symfony 8.2 messages use `::class` of an object where 362 use `get_debug_type()`, about one in nine. |
| No `else`, `elseif` or `break` after a branch that returns or throws. | partial | `no_useless_else` (done) | Disagreement: Symfony's set keeps some of them. |
| No spaces around the brackets of an offset. | partial | `no_spaces_around_offset` (partial) |  |
| A `use` statement for every class outside the global namespace. | partial | `fully_qualified_strict_types` (done), `global_namespace_import` (done) | Names are shortened where an import exists; a missing import is not added or reported. |
| `null` last in a union type, also in PHPDoc. | partial | `ordered_types` (partial), `phpdoc_types_order` (done) |  |

## Naming

| Requirement | Coverage | Done by | Notes |
| --- | --- | --- | --- |
| camelCase variables, functions, methods and arguments. | reported | `variable-name`, `function-name`, `method-name`, `property-name` (no exact fix) |  |
| snake_case configuration parameters, route names and Twig variables. | not possible |  | They are values in YAML, Twig and PHP strings, which a linter cannot tell from other strings. |
| SCREAMING_SNAKE_CASE constants. | reported | `constant-name` (no exact fix) |  |
| UpperCamelCase enumeration cases. | partial | `symfony/enum_case_name` (no fix) | A name in capitals only, such as `GET`, may be an acronym and is not reported, nor is an underscore between digits, as in `V7_1`, or before a leading digit, as in `_404`. `Class_` is left alone, as PHP refuses a case named `Class`. |
| Namespaces for all classes, and UpperCamelCase class, interface, trait and enum names. | reported | `class-name`, `interface-name`, `trait-name`, `enum-name` (no exact fix) | A missing namespace is not reported. |
| Abstract classes prefixed `Abstract`, PHPUnit test cases aside. | reported | `class-name` (no exact fix) | Mago reports `*TestCase` classes too. |
| Interfaces suffixed `Interface`. | reported | `interface-name` (no exact fix) |  |
| Traits suffixed `Trait`. | reported | `trait-name` (no exact fix) |  |
| No other suffixes for classes and enumerations. | partial | `symfony/no_enum_suffix` (no fix) | Only `Enum` on an enumeration, and not where PHP refuses the name without it, as for `ListEnum`. Whether another ending is a suffix or part of the name cannot be told: `SourceClass` is about a source class. |
| Exceptions suffixed `Exception`. | reported | `symfony/exception_suffix` (no fix) | A class is taken for one where its parent ends in `Exception` or is PHP's own `SoapFault` or `mysqli_sql_exception`; subclasses of `Error` are not. |
| Attributes about service configuration prefixed `As`. | not possible |  | What an attribute is for cannot be read from its code. |
| Attributes about controller arguments prefixed `Map`. | not possible |  | What an attribute is for cannot be read from its code. |
| UpperCamelCase PHP file names. | reported | `file-name` (no exact fix) | A file named after its class, whose name is checked above. `symfony/psr_autoloading` renames the class, so a mismatch can be reported by both. |
| snake_case names for Twig templates and web assets. | not possible |  | They are not PHP files. |
| `bool`, `int` and `float` in PHPDoc and casts. | done | `phpdoc_scalar` (done), `short_scalar_cast` (done) |  |

## Service naming

| Requirement | Coverage | Done by | Notes |
| --- | --- | --- | --- |
| A service is named after its class; further services of a class use lowercase names. | not possible |  | Service definitions live in YAML, XML and configurator calls, out of a style rule's reach. |
| Lowercase parameter names, except environment variables. | not possible |  | Parameters live in configuration files. |
| A class alias for every public service. | not possible |  | Whether a service is public is decided by the container, not one file. |

## Documentation

| Requirement | Coverage | Done by | Notes |
| --- | --- | --- | --- |
| PHPDoc only where it adds to the name, the native type and the context. | partial | `no_superfluous_phpdoc_tags` (done), `phpdoc_no_useless_inheritdoc` (done) | Whether a description adds anything takes a reader. |
| Only the annotations and types of the PHPDoc reference. | partial | `symfony/phpdoc_reference_tags`, `symfony/phpdoc_reference_types` (no fix) | Both rules are off in the preset. `phpdoc_reference_tags`: Symfony 8.2 writes `@experimental` 244 times, and `@param-immediately-invoked-callable` and type aliases such as `@psalm-type`. Annotations that start with a capital, hold a `\` or are followed by `(` are left alone. `phpdoc_reference_types`: about one in twelve of its typed tags uses a shape or another type of static analysers. Only shapes, integer ranges, hyphenated names other than `array-key`, `class-string`, `pure-callable` and `pure-closure`, and conditional types outside `@psalm-return` are reported, as a plain word may name a class. The types in `@template` bounds, `@method` and tags such as `@phpstan-param`, `@phpstan-return` and `@psalm-var` are not read. |
| Annotations grouped by type, with a blank line between groups. | partial | `phpdoc_separation` (done) | Annotations of one type that start out apart, such as two `@see`, are not moved together. |
| No `@return` when a method returns nothing. | reported | `symfony/phpdoc_return_void` (no fix) | `@return void` is reported, unless the body returns a value or yields. `no_superfluous_phpdoc_tags` removes it next to a native `void`. |
| No one-line PHPDoc on classes, methods and functions. | reported | `symfony/phpdoc_one_line` (no fix) |  |
| `@author` may be added. | not possible |  | Optional, so there is nothing to enforce. |

## License

| Requirement | Coverage | Done by | Notes |
| --- | --- | --- | --- |
| The license header at the top of every file. | partial | `symfony/license_header` (no fix) | It checks that a comment naming a license or a copyright comes before the code, not the wording. Files without a namespace, class, interface, trait, enum or function are left alone. Off in the preset, as the requirement is about Symfony's own repository; PHP-CS-Fixer sets the header there, not in `@Symfony`. |
