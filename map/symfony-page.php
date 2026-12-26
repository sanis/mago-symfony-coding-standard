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
        PageItem::notChecked('`return null;` for a nullable value, `return;` in a `void` function.', Entry::planned()),
        PageItem::notChecked('No `void` return type on methods in tests.', Entry::planned()),
        PageItem::checkedBy('Braces around every control structure body.', 'control_structure_braces')
            ->noting('No braces and no report for a labelled statement, a body that starts with `(` after `else` or `do`, one that ends in `?>` before `else`, `elseif` or the `while` of a `do`, or one with no `;` whose line comment runs up to `?>`.', inPart: true),
        PageItem::notChecked('One class per file, private helper classes aside.', Entry::reports('single-class-per-file'))
            ->proven('<?php final class A {}', '<?php final class A {} final class B {}')
            ->noting('Mago reports helper classes too.'),
        PageItem::checkedBy('Parent class and interfaces on the line of the class name.', 'class_definition'),
        PageItem::notChecked('Properties before methods.', Entry::planned())
            ->noting('PHP-CS-Fixer\'s `ordered_class_elements` only orders trait imports in Symfony\'s set.'),
        PageItem::notChecked('Public, then protected, then private methods; constructor, `setUp()` and `tearDown()` first.', Entry::planned()),
        PageItem::checkedBy('Arguments on one line with the name, except promoted constructor properties, one per line.', 'method_argument_space')
            ->noting('Disagreement: Symfony\'s set keeps arguments written over several lines (`on_multiline: ignore`).', inPart: true),
        PageItem::checkedBy('Parentheses when instantiating a class.', 'new_with_parentheses')
            ->noting('Disagreement: Symfony\'s set removes them for anonymous classes.'),
        PageItem::notChecked('Exception and error messages built with `sprintf()`.', Entry::planned()),
        PageItem::notChecked('No backticks in messages; names are quoted with double quotes.', Entry::planned()),
        PageItem::notChecked('Messages start with a capital letter and end with a dot.', Entry::planned()),
        PageItem::notChecked('`get_debug_type()`, not `::class`, for class names in messages.', Entry::planned()),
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
        PageItem::notChecked('UpperCamelCase enumeration cases.', Entry::planned()),
        PageItem::notChecked('Namespaces for all classes, and UpperCamelCase class, interface, trait and enum names.', Entry::reports('class-name interface-name trait-name enum-name'))
            ->proven(
                '<?php enum InputMode {} final class InputFilter {} interface InputLoaderInterface {} trait InputLoaderTrait {}',
                '<?php enum input_mode {} final class input_filter {} interface input_loaderInterface {} trait input_loaderTrait {}',
            )
            ->noting('A missing namespace is not reported.'),
        PageItem::notChecked('Abstract classes prefixed `Abstract`, PHPUnit test cases aside.', Entry::reports('class-name'))
            ->proven('<?php abstract class AbstractThing {}', '<?php abstract class Thing {}')
            ->noting('Mago reports `*TestCase` classes too.'),
        PageItem::notChecked('Interfaces suffixed `Interface`.', Entry::reports('interface-name'))
            ->proven('<?php interface LoaderInterface {}', '<?php interface Loader {}'),
        PageItem::notChecked('Traits suffixed `Trait`.', Entry::reports('trait-name'))
            ->proven('<?php trait LoaderTrait {}', '<?php trait Loader {}'),
        PageItem::notChecked('No other suffixes for classes and enumerations.', Entry::planned()),
        PageItem::notChecked('Exceptions suffixed `Exception`.', Entry::planned()),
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
        PageItem::notChecked('Only the annotations and types of the PHPDoc reference.', Entry::planned()),
        PageItem::checkedBy('Annotations grouped by type, with a blank line between groups.', 'phpdoc_separation')
            ->noting('Annotations of one type that start out apart, such as two `@see`, are not moved together.', inPart: true),
        PageItem::notChecked('No `@return` when a method returns nothing.', Entry::planned())
            ->noting('`no_superfluous_phpdoc_tags` covers `@return void` next to a native `void`.'),
        PageItem::notChecked('No one-line PHPDoc on classes, methods and functions.', Entry::planned()),
        PageItem::notChecked('`@author` may be added.', Entry::impossible('Optional, so there is nothing to enforce.')),
    ],
    'License' => [
        PageItem::notChecked('The license header at the top of every file.', Entry::planned())
            ->noting('Applies to Symfony\'s own repository; PHP-CS-Fixer sets it there, not in `@Symfony`.'),
    ],
];
