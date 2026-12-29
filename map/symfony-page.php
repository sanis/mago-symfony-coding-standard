<?php

/*
 * Every requirement of https://symfony.com/doc/current/contributing/code/standards.html
 *
 * Where the page and PHP-CS-Fixer's `@Symfony` sets disagree, this package
 * follows the sets, and the note says so.
 */

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;
use Sanis\MagoSymfony\Tests\Compatibility\PageItem;

return [
    'Structure' => [
        PageItem::checkedBy('A single space after each comma delimiter.', 'whitespace_after_comma_in_array', 'method_argument_space'),
        PageItem::checkedBy('A single space around binary operators, except concatenation.', 'binary_operator_spaces', 'concat_space'),
        PageItem::checkedBy('Unary operators adjacent to their variable.', 'unary_operator_spaces'),
        PageItem::notChecked('Identical comparison, unless type juggling is needed.', Entry::reports('identity-comparison'))
            ->proven('<?php $same = $a === $b;', '<?php $same = $a == $b;')
            ->noting('It cannot tell when the juggling is wanted.'),
        PageItem::checkedBy('Yoda conditions when comparing a variable with an expression.', 'yoda_style'),
        PageItem::checkedBy('A comma after the last item of a multi-line array.', 'trailing_comma_in_multiline'),
        PageItem::checkedBy('A blank line before `return`, unless it is alone in its block.', 'blank_line_before_statement'),
        PageItem::notChecked('`return null;` for a nullable value, `return;` in a `void` function.', Entry::reportedByExtension('return_null'))
            ->proven(
                '<?php function find(bool $found) { if ($found) { return 1; } return null; }',
                '<?php function find(bool $found) { if ($found) { return 1; } return; }',
            )
            ->noting('With a native return type PHP refuses the wrong form itself. Without one, only functions whose docblock or other returns show what they are.', inPart: true),
        PageItem::notChecked('No `void` return type on methods in tests.', Entry::reportedByExtension('test_void_return test_helper_void_return'))
            ->proven(
                '<?php final class ExampleTest extends \\PHPUnit\\Framework\\TestCase { public function testIt() { $this->check(); } private function check() {} }',
                '<?php final class ExampleTest extends \\PHPUnit\\Framework\\TestCase { public function testIt(): void { $this->check(); } private function check(): void {} }',
            )
            ->noting('A method that overrides a `void` one must keep the type, so only two kinds are reported. `test_void_return`: test methods of classes that extend `TestCase`, `KernelTestCase` or `WebTestCase` and implement no interface, unless `#[Override]` or a `parent::` call shows that they override one; none of the about 34,000 test methods of Symfony 8.2 has `void`, though the demo application\'s have it. `test_helper_void_return`: private methods of tests; off in the preset, as Symfony 8.2 types 156 of them `void`. Neither rule looks at a class that uses a trait.', inPart: true),
        PageItem::checkedBy('Braces around every control structure body.', 'control_structure_braces')
            ->noting('No braces and no report for a labelled statement.', inPart: true),
        PageItem::notChecked('One class per file, private helper classes aside.', Entry::reports('single-class-per-file'))
            ->proven('<?php final class A {}', '<?php final class A {} final class B {}')
            ->noting('Mago reports helper classes too.'),
        PageItem::checkedBy('Parent class and interfaces on the line of the class name.', 'class_definition'),
        PageItem::notChecked('Properties before methods.', Entry::reportedByExtension('class_member_order'))
            ->proven(
                '<?php final class A { private int $count = 0; public function count(): int { return $this->count; } }',
                '<?php final class A { public function count(): int { return $this->count; } private int $count = 0; }',
            )
            ->noting('PHP-CS-Fixer\'s `ordered_class_elements` only orders trait imports in Symfony\'s set.'),
        PageItem::notChecked('Public, then protected, then private methods; constructor, `setUp()` and `tearDown()` first.', Entry::reportedByExtension('class_member_order method_visibility_order'))
            ->proven(
                '<?php final class A { public function __construct() {} public function a(): void {} private function b(): void {} }',
                '<?php final class A { private function b(): void {} public function a(): void {} public function __construct() {} }',
            )
            ->noting('`class_member_order` reports a late constructor, and in classes whose parent ends in `Test` or `TestCase` a late `setUp()` or `tearDown()`. `method_visibility_order` reports the order by visibility; it is off in the preset, as about one in five Symfony 8.2 classes with methods of several visibilities orders them otherwise.'),
        PageItem::checkedBy('Arguments on one line with the name, except promoted constructor properties, one per line.', 'method_argument_space')
            ->noting('Disagreement: Symfony\'s set keeps arguments written over several lines (`on_multiline: ignore`).', inPart: true),
        PageItem::checkedBy('Parentheses when instantiating a class.', 'new_with_parentheses')
            ->noting('Symfony\'s set removes them for anonymous classes.', inPart: true),
        PageItem::notChecked('Exception and error messages built with `sprintf()`.', Entry::reportedByExtension('exception_message_sprintf'))
            ->proven(
                '<?php throw new \\RuntimeException(sprintf(\'Cannot read "%s".\', $path));',
                '<?php throw new \\RuntimeException(\'Cannot read \'.$path);',
            )
            ->noting('A message here is that of an exception created where it is thrown: its first argument, apart from a status code, where that is written as a string, or its `message:` argument. For a class not named like one of PHP\'s own exceptions it has to hold a space and be the only string. Symfony\'s exceptions that build a longer message around their argument, or take something else first, are known. Messages assigned or returned first, made by a factory, thrown from within parentheses, as in `throw (new …)`, or passed to `trigger_error()` or `trigger_deprecation()` are not read. Off in the preset: about one in eight Symfony 8.2 messages that take a value are built otherwise.', inPart: true),
        PageItem::notChecked('No backticks in messages; names are quoted with double quotes.', Entry::reportedByExtension('exception_message_quotes'))
            ->proven(
                '<?php throw new \\LogicException(\'The "foo" option is missing.\');',
                '<?php throw new \\LogicException(\'The `foo` option is missing.\');',
            )
            ->noting('Messages as above. Single quotes are reported only around a value, as in `\'%s\'`. After an open bracket or an assignment they are taken for quoted code, so `(expected \'%s\')` is left alone.', inPart: true),
        PageItem::notChecked('Messages start with a capital letter and end with a dot.', Entry::reportedByExtension('exception_message_capital exception_message_dot'))
            ->proven(
                '<?php throw new \\LogicException(\'The option is missing.\');',
                '<?php throw new \\LogicException(\'the option is missing\');',
            )
            ->noting('Messages as above. A first word that is no plain word, such as `json_decode()`, and a value at either end are not judged. The capital is only asked for where a space follows the first word, so not in `\'missing: \'.$name` or `\'invalid, sorry.\'`. No dot is asked for where the last line of the message is itself indented, which is taken for quoted code; the indentation PHP removes from a heredoc does not count. Questions are left alone: none of the 52 in Symfony 8.2 has a dot after the question mark. On in the preset: outside its tests Symfony 8.2 follows the dot almost everywhere (28 of 5,543 messages have none). Most messages without one are in the tests (185 of 1,062 there), which nobody reads as an error.', inPart: true),
        PageItem::notChecked('`get_debug_type()`, not `::class`, for class names in messages.', Entry::reportedByExtension('exception_message_debug_type'))
            ->proven(
                '<?php throw new \\LogicException(sprintf(\'No "%s" here.\', get_debug_type($value)));',
                '<?php throw new \\LogicException(sprintf(\'No "%s" here.\', $value::class));',
            )
            ->noting('Messages as above, so deprecation messages are not read. `Foo::class`, `self::class` and `static::class` name a class without an object and are left alone. A `::class` in a `sprintf()` inside another, or in an arm of a `match`, is not found. Off in the preset: outside tests, 44 Symfony 8.2 messages use `::class` of an object where 362 use `get_debug_type()`, about one in nine.', inPart: true),
        PageItem::checkedBy('No `else`, `elseif` or `break` after a branch that returns or throws.', 'no_useless_else')
            ->noting('Disagreement: Symfony\'s set keeps some of them.', inPart: true),
        PageItem::checkedBy('No spaces around the brackets of an offset.', 'no_spaces_around_offset'),
        PageItem::checkedBy('A `use` statement for every class outside the global namespace.', 'fully_qualified_strict_types', 'global_namespace_import')
            ->noting('Names are shortened where an import exists; a missing import is not added or reported.', inPart: true),
        PageItem::checkedBy('`null` last in a union type, also in PHPDoc.', 'ordered_types', 'phpdoc_types_order'),
    ],
    'Naming' => [
        PageItem::notChecked('camelCase variables, functions, methods and arguments.', Entry::reports('variable-name function-name method-name property-name'))
            ->proven(
                '<?php final class A { public int $itemCount = 0; public function hasItems(int $minimumCount): bool { $isFull = true; return $isFull; } } function countItems(): void {}',
                '<?php final class A { public int $item_count = 0; public function has_items(int $minimum_count): bool { $is_full = true; return $is_full; } } function count_items(): void {}',
            ),
        PageItem::notChecked('snake_case configuration parameters, route names and Twig variables.', Entry::impossible('They are values in YAML, Twig and PHP strings, which a linter cannot tell from other strings.')),
        PageItem::notChecked('SCREAMING_SNAKE_CASE constants.', Entry::reports('constant-name'))
            ->proven('<?php final class A { public const IS_ARRAY = 1; }', '<?php final class A { public const isArray = 1; }'),
        PageItem::notChecked('UpperCamelCase enumeration cases.', Entry::reportedByExtension('enum_case_name'))
            ->proven('<?php enum Mode { case IsArray; }', '<?php enum Mode { case IS_ARRAY; }')
            ->noting('A name in capitals only, such as `GET`, may be an acronym and is not reported, nor is an underscore between digits, as in `V7_1`, or before a leading digit, as in `_404`. `Class_` is left alone, as PHP refuses a case named `Class`.', inPart: true),
        PageItem::notChecked('Namespaces for all classes, and UpperCamelCase class, interface, trait and enum names.', Entry::reports('class-name interface-name trait-name enum-name'))
            ->proven(
                '<?php enum InputMode {} final class InputFilter {} interface InputLoaderInterface {} trait InputLoaderTrait {}',
                '<?php enum input_mode {} final class input_filter {} interface input_loaderInterface {} trait input_loaderTrait {}',
            )
            ->noting('A missing namespace is not reported.'),
        PageItem::notChecked('Abstract classes prefixed `Abstract`, PHPUnit test cases aside.', Entry::reportedByExtension('abstract_class_prefix'))
            ->proven('<?php abstract class AbstractThing {} abstract class WebTestCase {}', '<?php abstract class Thing {}'),
        PageItem::notChecked('Interfaces suffixed `Interface`.', Entry::reports('interface-name'))
            ->proven('<?php interface LoaderInterface {}', '<?php interface Loader {}'),
        PageItem::notChecked('Traits suffixed `Trait`.', Entry::reports('trait-name'))
            ->proven('<?php trait LoaderTrait {}', '<?php trait Loader {}'),
        PageItem::notChecked('No other suffixes for classes and enumerations.', Entry::reportedByExtension('no_enum_suffix'))
            ->proven('<?php enum Mode { case On; }', '<?php enum ModeEnum { case On; }')
            ->noting('Only `Enum` on an enumeration, and not where PHP refuses the name without it, as for `ListEnum`. Whether another ending is a suffix or part of the name cannot be told: `SourceClass` is about a source class.', inPart: true),
        PageItem::notChecked('Exceptions suffixed `Exception`.', Entry::reportedByExtension('exception_suffix'))
            ->proven(
                '<?php final class MissingException extends \\RuntimeException {}',
                '<?php final class Missing extends \\RuntimeException {}',
            )
            ->noting('A class is taken for one where its parent ends in `Exception` or is PHP\'s own `SoapFault` or `mysqli_sql_exception`; subclasses of `Error` are not.'),
        PageItem::notChecked('Attributes about service configuration prefixed `As`.', Entry::impossible('What an attribute is for cannot be read from its code.')),
        PageItem::notChecked('Attributes about controller arguments prefixed `Map`.', Entry::impossible('What an attribute is for cannot be read from its code.')),
        PageItem::notChecked('UpperCamelCase PHP file names.', Entry::reports('file-name'))
            ->proven('<?php final class Example {}', '<?php final class Other {}')
            ->noting('A file named after its class, whose name is checked above. `symfony/psr_autoloading` renames the class, so a mismatch can be reported by both.'),
        PageItem::notChecked('snake_case names for Twig templates and web assets.', Entry::impossible('They are not PHP files.')),
        PageItem::checkedBy('`bool`, `int` and `float` in PHPDoc and casts.', 'phpdoc_scalar', 'short_scalar_cast'),
    ],
    'Service naming' => [
        PageItem::notChecked('A service is named after its class; further services of a class use lowercase names.', Entry::impossible('Service definitions live in YAML, XML and configurator calls, out of a style rule\'s reach.')),
        PageItem::notChecked('Lowercase parameter names, except environment variables.', Entry::impossible('Parameters live in configuration files.')),
        PageItem::notChecked('A class alias for every public service.', Entry::impossible('Whether a service is public is decided by the container, not one file.')),
    ],
    'Documentation' => [
        PageItem::checkedBy('PHPDoc only where it adds to the name, the native type and the context.', 'no_superfluous_phpdoc_tags', 'phpdoc_no_useless_inheritdoc')
            ->noting('Whether a description adds anything takes a reader.', inPart: true),
        PageItem::notChecked('Only the annotations and types of the PHPDoc reference.', Entry::reportedByExtension('phpdoc_reference_tags phpdoc_reference_types'))
            ->proven(
                '<?php /** @param list<string> $names */ function f(array $names) {}',
                '<?php /** @psalm-param non-empty-list<string> $names'."\n".' * @param non-empty-string $name */ function f(array $names, string $name) {}',
            )
            ->noting('Both rules are off in the preset. `phpdoc_reference_tags`: Symfony 8.2 writes `@experimental` 244 times, and `@param-immediately-invoked-callable` and type aliases such as `@psalm-type`. Annotations that start with a capital, hold a `\\` or are followed by `(` are left alone. `phpdoc_reference_types`: about one in twelve of its typed tags uses a shape or another type of static analysers. Only shapes, integer ranges, hyphenated names other than `array-key`, `class-string`, `pure-callable` and `pure-closure`, and conditional types outside `@psalm-return` are reported, as a plain word may name a class. The types in `@template` bounds, `@method` and tags such as `@phpstan-param`, `@phpstan-return` and `@psalm-var` are not read.', inPart: true),
        PageItem::checkedBy('Annotations grouped by type, with a blank line between groups.', 'phpdoc_separation')
            ->noting('Annotations of one type that start out apart, such as two `@see`, are not moved together.', inPart: true),
        PageItem::notChecked('No `@return` when a method returns nothing.', Entry::reportedByExtension('phpdoc_return_void'))
            ->proven(
                '<?php /**'."\n".' * Resets.'."\n".' */ function reset() {}',
                '<?php /**'."\n".' * @return void'."\n".' */ function reset() {}',
            )
            ->noting('`@return void` is reported, unless the body returns a value or yields. `no_superfluous_phpdoc_tags` removes it next to a native `void`.'),
        PageItem::notChecked('No one-line PHPDoc on classes, methods and functions.', Entry::reportedByExtension('phpdoc_one_line'))
            ->proven(
                '<?php /**'."\n".' * A thing.'."\n".' */ final class Thing {}',
                '<?php /** A thing. */ final class Thing {}',
            ),
        PageItem::notChecked('`@author` may be added.', Entry::impossible('Optional, so there is nothing to enforce.')),
    ],
    'License' => [
        PageItem::notChecked('The license header at the top of every file.', Entry::reportedByExtension('license_header'))
            ->proven(
                '<?php /* For the license information, see the LICENSE file. */ namespace App; final class A {}',
                '<?php namespace App; final class A {}',
            )
            ->noting('It checks that a comment naming a license or a copyright comes before the code, not the wording. Files without a namespace, class, interface, trait, enum or function are left alone. Off in the preset, as the requirement is about Symfony\'s own repository; enable `symfony/header_comment` with your own text to write the header.', inPart: true),
    ],
];
