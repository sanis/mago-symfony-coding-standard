<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/**
 * The rules for the requirements of Symfony's coding standard page that
 * PHP-CS-Fixer has no fixer for. A line that a rule is to report ends in `// !`.
 */
#[RequiresPhp('>= 8.5.0')]
final class PageRulesTest extends TestCase
{
    /** @return iterable<string, array{string, string}> the rule and the code */
    public static function cases(): iterable
    {
        yield 'only abstract classes other than test cases need the prefix' => ['abstract_class_prefix', <<<'PHP'
            abstract class
                Foo {} // !
            abstract readonly class Service {} // !
            abstract class AbstractFoo {}
            abstract class FooTestCase {}
            final class Bar {}
            $instance = new class {};
            interface FooInterface {}
            PHP];
        yield 'return null beside a returned value' => ['return_null', <<<'PHP'
            function a($x) {
                if ($x) {
                    return [$x];
                }
                return; // !
            }
            function b($x) {
                if ($x) {
                    return (string) $x;
                }
                return; // !
            }
            function c($x) {
                if ($x) {
                    return null;
                }
                return $x;
            }
            PHP];
        yield 'return in the docblock\'s words' => ['return_null', <<<'PHP'
            /** @return void */
            function a() {
                return null; // !
            }
            #[Foo]
            /** @return void */
            function afterAttribute() {
                return null; // !
            }
            final class B {
                #[Foo(static function () { return; })]
                /** @return void */
                public static function e() {
                    return null; // !
                }
                /** @return void */
                final protected static function f() {
                    return null; // !
                }
            }
            /** @return int|null */
            function b() {
                return; // !
            }
            /** @return (string|null) */
            function parenthesized() {
                return; // !
            }
            /**
             * @return void
             * @phpstan-return void
             */
            function twiceVoid() {
                return null; // !
            }
            /** @return (callable(): void)|null */
            function callableOrNull() {
                return; // !
            }
            /** @return callable(): void */
            function callback($x) {
                if ($x) {
                    return static fn () => 1;
                }
                return; // !
            }
            /** @return ?array<int, string> */
            function c() {
                return; // !
            }
            final class A {
                /**
                 * @return void
                 */
                #[\Deprecated]
                public static function d() {
                    return NULL; // !
                }
            }
            PHP];
        yield 'return where the file does not show what the function is' => ['return_null', <<<'PHP'
            function nothing() {
                return;
            }
            function onlyNull($x) {
                if ($x) {
                    return;
                }
                return null;
            }
            function maybeVoid($x) {
                if ($x) {
                    return;
                }
                return parent::boot();
            }
            function generator($x) {
                if ($x) {
                    return;
                }
                yield 1;
                return 2;
            }
            /** @return string|void */
            function either($x) {
                if ($x) {
                    return 'a';
                }
                return;
            }
            #[Foo]
            /** @return string|void */
            function eitherAfterAttribute($x) {
                if ($x) {
                    return 'a';
                }
                return;
            }
            /** @return ($x is true ? string : void) */
            function conditional($x) {
                if ($x) {
                    return 'a';
                }
                return;
            }
            /**
             * @return ($x is true
             *     ? string
             *     : void)
             */
            function conditionalOverLines($x) {
                if ($x) {
                    return 'a';
                }
                return;
            }
            /** @return (string|void) */
            function parenthesized($x) {
                if ($x) {
                    return 'a';
                }
                return;
            }
            /** @phpstan-return string|void */
            function forPhpstan($x) {
                if ($x) {
                    return 'a';
                }
                return;
            }
            /**
             * @return string
             * @psalm-return string|void
             */
            function forPsalm($x) {
                if ($x) {
                    return 'a';
                }
                return;
            }
            /** @return void */
            function wrongDocblock($x) {
                if ($x) {
                    return 'a';
                }
                return null;
            }
            function nested() {
                $f = function () {
                    return 1;
                };
                $g = fn () => 1;
                return;
            }
            function typed(): ?int {
                return null;
            }
            final class A {
                public function __construct($x) {
                    if ($x) {
                        return;
                    }
                    return 1;
                }
            }
            return 1;
            PHP];
        yield 'void on test methods' => ['test_void_return', <<<'PHP'
            namespace App\Tests;

            use PHPUnit\Framework\Attributes\Test;
            use PHPUnit\Framework\TestCase;
            use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

            final class ATest extends TestCase {
                public function testIt(): void {} // !
                #[Test]
                public function it(): void {} // !
                /** @test */
                public function other(): void {} // !
                public static function testStatic(): void {} // !
            }
            final class BTest extends WebTestCase {
                public function testIt(): VOID {} // !
                #[Group(\Override::class)]
                public function testGrouped(): void {} // !
            }
            PHP];
        yield 'void that may be needed' => ['test_void_return', <<<'PHP'
            namespace App\Tests;

            use PHPUnit\Framework\Attributes\Test;
            use PHPUnit\Framework\TestCase;

            final class ATest extends TestCase {
                #[Group(Test::class)]
                public function grouped(): void {}
                protected function setUp(): void {}
                public static function setUpBeforeClass(): void {}
                public function helper(): void {}
                private function testPrivate(): void {}
                #[\Override]
                public function testOverridden(): void {}
                public function testParent(): void { parent::testParent(); }
                public function testData(): iterable { return []; }
            }
            final class BTest extends AbstractThingTestCase {
                public function testIt(): void {}
            }
            final class CTest extends Command {
                public function testIt(): void {}
            }
            final class D {
                public function testIt(): void {}
            }
            $double = new class extends TestCase {
                public function testIt(): void {}
            };
            final class ETest extends TestCase {
                use RequiresVoid;
                public function testIt(): void {}
            }
            final class FTest extends TestCase implements RequiresVoid {
                public function testIt(): void {}
            }
            PHP];
        yield 'void on private test helpers' => ['test_helper_void_return', <<<'PHP'
            final class ATest extends AbstractThingTest {
                private function check(): void {} // !
                private static function reset(): void {} // !
                protected function kept(): void {}
                public function testIt(): void {}
                private function value(): int { return 1; }
            }
            final class B extends Command {
                private function check(): void {}
            }
            trait CTest {
                private function check(): void {}
            }
            final class DTest extends TestCase {
                use RequiresCheck;
                private function check(): void {}
            }
            PHP];
        yield 'properties before methods' => ['class_member_order', <<<'PHP'
            final class A {
                use SomeTrait;
                public const B = 1;
                public function a() {}
                public const C = 2;
                private int $b; // !
                public static $c = []; // !
            }
            trait T {
                abstract public function a();
                private $b; // !
            }
            $x = new class {
                public function a() {}
                private $b; // !
            };
            PHP];
        yield 'constructor and fixtures first' => ['class_member_order', <<<'PHP'
            final class A {
                public static function create() {}
                public function __construct(private int $a = 0, public $b = null) {} // !
            }
            final class ATest extends TestCase {
                public function testIt() {}
                protected function setUp(): void {} // !
                protected function tearDown(): void {}
            }
            PHP];
        yield 'members in order' => ['class_member_order', <<<'PHP'
            final class A {
                private int $a;
                public function __construct(private int $b = 0) {}
                public function c() {}
            }
            final class BTest extends TestCase {
                public static function setUpBeforeClass(): void {}
                protected function setUp(): void {}
                public function __construct() {}
                protected function tearDown(): void {}
                public function testIt() {}
            }
            final class C extends Command {
                public function a() {}
                public function setUp() {}
            }
            trait D {
                public function a() {}
                public function tearDown() {}
            }
            PHP];
        yield 'methods by visibility' => ['method_visibility_order', <<<'PHP'
            final class A {
                private function a() {}
                public function b() {} // !
                protected function c() {}
                public function d() {}
            }
            abstract class B {
                abstract protected function a();
                function b() {} // !
            }
            final class C {
                public function a() {}
                private function setUp() {}
                protected function b() {} // !
            }
            PHP];
        yield 'methods in order' => ['method_visibility_order', <<<'PHP'
            final class A {
                public function a() {}
                protected function b() {}
                private function c() {}
                public function __construct() {}
            }
            final class BTest extends TestCase {
                protected function setUp(): void {}
                public function testIt() {}
                private function helper() {}
                protected function tearDown(): void {}
                public static function tearDownAfterClass(): void {}
            }
            final class C extends Command {
                protected function a() {}
                public function setUp() {}
            }
            PHP];
        yield 'enum cases' => ['enum_case_name', <<<'PHP'
            enum A: string {
                case is_array = 'a'; // !
                case isArray = 'b'; // !
                case IS_ARRAY = 'c'; // !
                case Is_Array = 'd'; // !
                case IsArray = 'e';
                case Utf8 = 'f';
                case V7_1 = 'g';
                case GET = 'h';
                case Class_ = 'l';
                case _404 = 'm';
                case Function_ = 'n'; // !
                case _foo = 'o'; // !
                public const not_a_case = 1;
                #[Label('x')]
                case IN_PROGRESS = 'i'; // !
                #[ORM\Label(name: 'x')]
                case Active = 'j';
                #[\App\Tint(Color::DARK_RED)]
                case Red = 'k';
            }
            enum B {
                #[Label('x')] case IN_REVIEW; // !
                #[ORM\Label(name: 'x')] case Done;
            }
            switch ($a) { case is_array: break; }
            PHP];
        yield 'enum suffix' => ['no_enum_suffix', <<<'PHP'
            enum ModeEnum {} // !
            enum HTTPEnum {} // !
            enum UserIDEnum {} // !
            enum Enum {}
            enum Enumeration {}
            enum ListEnum {}
            enum StringEnum {}
            enum ResourceEnum {} // !
            enum MapENUM {}
            final class MapEnum {}
            final class SourceClass {}
            PHP];
        yield 'exception suffix' => ['exception_suffix', <<<'PHP'
            namespace App;

            use RuntimeException as Failure;
            use Symfony\Component\HttpKernel\Exception\HttpException;

            class A extends \Exception {} // !
            class B extends Failure {} // !
            class C extends HttpException {} // !
            class D extends \mysqli_sql_exception {} // !
            abstract class E extends Exception\InvalidArgumentException {} // !
            class L extends \SoapFault {} // !
            class M extends SoapFault {}
            class FException extends \Exception {}
            class G extends \Error {}
            class H extends TypeError {}
            class I extends Command {}
            class J implements ExceptionInterface {}
            $k = new class extends \Exception {};
            PHP];
        yield 'messages built without sprintf' => ['exception_message_sprintf', <<<'PHP'
            throw new \RuntimeException('Cannot read '.$path); // !
            throw new \RuntimeException("Cannot read $path."); // !
            throw new \RuntimeException("Cannot read {$this->path}."); // !
            throw new \RuntimeException(sprintf('Cannot read "%s": ', $path).$error); // !
            throw new \RuntimeException(sprintf('Cannot read '.$what.' "%s".', $path)); // !
            throw new \RuntimeException(__CLASS__.' cannot be serialized.'); // !
            throw new MissingFileException('Cannot read the file '.$path); // !
            throw new HttpException(Response::HTTP_NOT_FOUND, 'No page at '.$path); // !
            throw new HttpException(404, message: 'No page at '.$path); // !
            $x ?? throw new \RuntimeException('Missing '.$name); // !
            PHP];
        yield 'messages that need no sprintf, or are not read' => ['exception_message_sprintf', <<<'PHP'
            throw new \RuntimeException(sprintf('Cannot read "%s".', $path));
            throw new \RuntimeException('Cannot read the file, '.
                'as it is missing.');
            throw new \RuntimeException('Cannot read the file.'.\PHP_EOL.'It is missing.');
            throw new \RuntimeException(sprintf('Cannot read "%s".', $path).' It is missing.');
            throw new \RuntimeException($message);
            throw new \RuntimeException($ok ? 'Cannot read '.$path : $message);
            throw new \RuntimeException(implode(' ', $errors));
            throw new \RuntimeException(...$arguments);
            throw new UnexpectedTypeException($value, 'the '.$type);
            throw new MissingFileException('file.'.$extension);
            throw new \SoapFault('Server.'.$code, $message);
            throw $this->createException('Cannot read '.$path);
            $e = new \RuntimeException('Cannot read '.$path);
            trigger_error('Cannot read '.$path);
            PHP];
        yield 'quotes in messages' => ['exception_message_quotes', <<<'PHP'
            throw new \LogicException('The `foo` option is missing.'); // !
            throw new \LogicException(sprintf('The `%s` option is missing.', $name)); // !
            throw new \LogicException(sprintf('The \'%s\' option is missing.', $name)); // !
            throw new \LogicException("The option '$name' is missing."); // !
            throw new \LogicException("The option '".$name."' is missing."); // !
            throw new \LogicException(sprintf('Only these are known: \'%s\'.', implode('\', \'', $known))); // !
            PHP];
        yield 'quotes that are no names' => ['exception_message_quotes', <<<'PHP'
            throw new \LogicException(sprintf('The "%s" option doesn\'t exist.', $name));
            throw new \LogicException(sprintf('Use "[service(\'%s\'), \'%s\']" instead.', $id, $method));
            throw new \LogicException(sprintf('Call "get(\'%s\')" first.', $name));
            throw new \LogicException(sprintf('Set "key = \'%s\'" in the file.', $value));
            throw new \LogicException(sprintf('Use the \'foo\' option of "%s".', $name));
            throw new \LogicException('It wasn\'t found.');
            PHP];
        yield 'messages starting in lowercase' => ['exception_message_capital', <<<'PHP'
            throw new \LogicException('the option is missing.'); // !
            throw new \LogicException(sprintf('option "%s" is missing.', $name)); // !
            throw new \LogicException('the option '.$name); // !
            throw new MissingOptionException('the option is missing.'); // !
            PHP];
        yield 'messages starting as they may' => ['exception_message_capital', <<<'PHP'
            throw new \LogicException('The option is missing.');
            throw new \LogicException(sprintf('"%s" is missing.', $name));
            throw new \LogicException(sprintf('%s is missing.', $name));
            throw new \LogicException($name.' is missing.');
            throw new \LogicException('json_decode() failed.');
            throw new \LogicException('cURL is not installed.');
            throw new \LogicException('ext-intl is not installed.');
            throw new \LogicException('setUp() was not called.');
            throw new \LogicException('boom');
            throw new UnexpectedTypeException($value, 'array or iterable');
            PHP];
        yield 'messages without a dot' => ['exception_message_dot', <<<'PHP'
            throw new \LogicException('The option is missing'); // !
            throw new \LogicException('boom'); // !
            throw new \LogicException('Stop!'); // !
            throw new \LogicException(sprintf('The option "%s"', $name)); // !
            throw new \LogicException(sprintf('The option of %s is at 100%%', $name)); // !
            throw new \LogicException($name.' is missing'); // !
            throw new \Symfony\Component\Console\Exception\RunCommandFailedException('the command failed without a dot', $context); // !
            PHP];
        yield 'messages ending as they may' => ['exception_message_dot', <<<'PHP'
            throw new \LogicException('The option is missing.');
            throw new \LogicException('Did you forget the option?');
            throw new \LogicException("The option is missing.\n");
            throw new \LogicException('The option is missing (see "Options".)');
            throw new \LogicException('The option is missing, as in "the file is gone."');
            throw new \LogicException('The option is missing: '.$name);
            throw new \LogicException(sprintf('The option is missing: %s', $name));
            throw new \LogicException("The option is missing: $name");
            throw new \LogicException(sprintf($template, $name));
            throw new \LogicException("Add this to the file:\n\n    option: true");
            throw new MissingOptionException('option');
            throw new UnauthorizedHttpException('Basic realm="Secured Area"', 'No.');
            throw new \Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException('Basic realm="Secured Area"');
            throw new \Symfony\Component\Validator\Exception\UnexpectedValueException('value', 'int');
            throw new \Symfony\Component\Validator\Exception\UnexpectedTypeException('a value', Foo::class);
            PHP];
        yield 'arguments that are no message, or only a part of one' => ['exception_message_capital', <<<'PHP'
            use Symfony\Component\JsonPath\Exception\InvalidJsonPathException;
            use Symfony\Component\JsonPath\Exception\JsonCrawlerException;

            throw new InvalidJsonPathException('unclosed bracket.', $position);
            throw new InvalidJsonPathException(message: 'unclosed bracket.');
            throw new JsonCrawlerException($path, message: 'unexpected end.');
            throw new \Symfony\Component\ExpressionLanguage\SyntaxError('unexpected token', $cursor);
            throw new \Symfony\Component\Dotenv\Exception\FormatException('missing quote', $context);
            throw new \Symfony\Component\Intl\Exception\UnexpectedTypeException('a value', 'int');
            throw new \Symfony\Component\Process\Exception\ProcessStartFailedException($process, message: 'no such file');
            PHP];
        yield 'class names and resources are no message' => ['exception_message_dot', <<<'PHP'
            use Symfony\Component\VarExporter\Exception\ClassNotFoundException;
            use Symfony\Component\VarExporter\Exception\NotInstantiableTypeException;

            throw new NotInstantiableTypeException(get_resource_type($value).' resource');
            throw new ClassNotFoundException('Some Class');
            throw new \Symfony\Component\JsonPath\Exception\InvalidJsonStringInputException('unexpected end of input');
            PHP];
        yield 'a named message after something else' => ['exception_message_capital', <<<'PHP'
            use Symfony\Component\DependencyInjection\Exception\AutowiringFailedException;
            use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

            throw new UnauthorizedHttpException('Basic realm', message: 'the token is wrong.'); // !
            throw new UnauthorizedHttpException('the realm', 'the token is wrong.');
            throw new AutowiringFailedException('the service', message: 'the argument is missing.'); // !
            throw new MissingThingException('one thing', 'another thing', message: 'the thing is missing.'); // !
            PHP];
        yield 'class names by ::class' => ['exception_message_debug_type', <<<'PHP'
            throw new \LogicException(sprintf('No "%s" here.', $value::class)); // !
            throw new \LogicException(sprintf('No "%s" here.', $this->value::class)); // !
            throw new \LogicException(sprintf('No "%s" here.', $this->value()::class)); // !
            throw new \LogicException(sprintf('No "%s" here.', $values[0]::class)); // !
            throw new \LogicException('No '.$value::class.' here.'); // !
            throw new \LogicException(sprintf('No "%s" here.', $name ?? $value::class)); // !
            throw new \LogicException(sprintf('No "%s" here.', $ok ? 'x' : $value::class)); // !
            PHP];
        yield 'class names that get_debug_type cannot give, or that are not named' => ['exception_message_debug_type', <<<'PHP'
            throw new \LogicException(sprintf('No "%s" here.', Foo::class));
            throw new \LogicException(sprintf('No "%s" here, nor "%s".', self::class, static::class));
            throw new \LogicException(sprintf('No "%s" here.', get_debug_type($value)));
            throw new \LogicException(sprintf('No "%s" here.', $this->names[$value::class]));
            throw new \LogicException(sprintf('No "%s" here.', $this->name($value::class)));
            throw new \LogicException(sprintf('No "%s" here.', $value::class === Foo::class ? 'x' : 'y'));
            throw new \Symfony\Component\VarExporter\Exception\NotInstantiableTypeException($value::class);
            throw new UnexpectedTypeException($value::class, Foo::class);
            PHP];
        yield 'tags outside the reference' => ['phpdoc_reference_tags', <<<'PHP'
            /**
             * @experimental // !
             * @psalm-type Name = string // !
             * @template-covariant T // !
             * @phpstan-return void // !
             * @dataProvider provide // !
             */
            function a() {}
            PHP];
        yield 'tags of the reference, generics and annotations' => ['phpdoc_reference_tags', <<<'PHP'
            /**
             * @author Jane Doe <jane@example.com>
             * @template T of object
             * @psalm-template U
             * @extends Base<T>
             * @implements \IteratorAggregate<T>
             * @psalm-return ($x is true ? T : null)
             * @ORM\Column
             * @Route("/")
             * @group("legacy")
             * @see Foo, where {@link bar} is
             * Write @experimental in the middle of a line.
             *     @nested in an example
             *
             * ```
             * @dataProvider provide
             * ```
             * <code>
             * @group legacy
             * </code>
             *
             * @inheritDoc
             */
            function a() {}
            // @experimental
            /* @experimental */
            PHP];
        yield 'tags after a code block that ends within a line' => ['phpdoc_reference_tags', <<<'PHP'
            /**
             * <code>$x->foo()</code>
             * @experimental // !
             * <code>
             * $x->foo();</code>
             * @experimental // !
             * ```foo```
             * @experimental // !
             * <code>a</code> <code>
             * @experimental
             * </code>
             * ```
             * echo '</code>';
             * @experimental
             * ```
             * Write ``` to fence code.
             * @experimental // !
             */
            function a() {}
            PHP];
        yield 'types in the aliases of typed tags' => ['phpdoc_reference_types', <<<'PHP'
            /**
             * @template-extends Base<array{a: int}> // !
             * @template-implements Base<non-empty-string> // !
             * @template-use Base<array{a: int}> // !
             * @psalm-extends Base<array{a: int}> // !
             * @phpstan-implements Base<array{a: int}> // !
             * @phpstan-use Base<int<0, max>> // !
             * @global array{a: int} $b // !
             */
            function a() {}
            PHP];
        yield 'types outside the reference' => ['phpdoc_reference_types', <<<'PHP'
            /**
             * @param array{a: int} $a // !
             * @param list<object{a: int}> $b // !
             * @param non-empty-string $c // !
             * @param positive-int|null $d // !
             * @param int<0, max> $e // !
             * @param ($a is null ? int : string) $f // !
             * @param non-empty-array{a: int} $g // !
             * @param non-empty-list{int} $h // !
             * @param list<non-empty-array{a: int}> $i // !
             * @param array {a: int} $j // !
             * @param non-empty-array {a: int} $k // !
             * @return non-empty-array {@see Foo} // !
             */
            function a() {}
            /** @var key-of<self::ALL> $g */ // !
            PHP];
        yield 'types of the reference, generics, constants and callables' => ['phpdoc_reference_types', <<<'PHP'
            /**
             * A non-empty-string in a description, as in array{a: int}.
             *
             * @param class-string<T>|class-string $a a non-empty-string
             * @param array<array-key, int> $b
             * @param list<Foo::BAR_*> $c
             * @param callable(int $a): void $d
             * @param pure-callable(): int $e
             * @param 'non-empty'|"a{b" $f
             * @param Foo[]|static|$this|iterable|null $g
             * @param array $h not a non-empty-array{a: int}
             * @psalm-return ($a is null ? int : string)
             * @phpstan-return non-empty-string
             */
            function a() {}
            PHP];
        yield 'return void' => ['phpdoc_return_void', <<<'PHP'
            /** @return void */ // !
            function a() {}
            interface B {
                /**
                 * @return void // !
                 */
                public function b();
            }
            final class C {
                /**
                 * @return void Nothing. // !
                 */
                #[\Deprecated]
                public function c($x) {
                    if ($x) {
                        return;
                    }
                    $y = function () { return 1; };
                    $z = fn () => 1;
                    new class { public function d() { return 1; } };
                }
            }
            PHP];
        yield 'the tag, not a mention or an example of it' => ['phpdoc_return_void', <<<'PHP'
            /**
             * Like a method with an `@return void`.
             *
             * @return void // !
             */
            function a() {}
            /**
             * ```
             * @return void
             * ```
             */
            function b() {}
            /**
             * <code>
             * @return void
             * </code>
             * @return void // !
             */
            function c() {}
            PHP];
        yield 'return void that says something else' => ['phpdoc_return_void', <<<'PHP'
            /** @return void */
            function a() { return 1; }
            /** @return void */
            function b() { yield 1; }
            /** @return void|int */
            function c() {}
            /** @return never */
            function d() { exit; }
            /** @return null */
            function e() {}
            /** @return void */
            $f = function () {};
            /**
             * @method void g()
             * @var \Closure():void
             */
            final class H {}
            PHP];
        yield 'a file without a license header' => ['license_header', <<<'PHP'
            namespace App; // !

            // Copyright after the namespace is not at the top.
            final class A {}
            PHP];
        yield 'a comment that names no license' => ['license_header', <<<'PHP'
            /* The entry point. */
            declare(strict_types=1);

            function a() {} // !
            PHP];
        yield 'a statement before the declaration' => ['license_header', <<<'PHP'
            require 'vendor/autoload.php'; // !

            final class A {}
            PHP];
        yield 'a license header' => ['license_header', <<<'PHP'
            /*
             * This file is part of the Acme package.
             *
             * For the full copyright and license information, please view the LICENSE file.
             */

            declare(strict_types=1);

            namespace App;

            final class A {}
            PHP];
        yield 'a license tag after declare' => ['license_header', <<<'PHP'
            declare(strict_types=1);

            /** @license MIT */
            namespace App;

            interface A {}
            PHP];
        yield 'a licence in British spelling' => ['license_header', <<<'PHP'
            /* This file is released under the MIT licence. */
            namespace App;
            PHP];
        yield 'a copyright written as (c)' => ['license_header', <<<'PHP'
            // (C) Acme
            namespace App;
            PHP];
        yield 'a copyright sign' => ['license_header', <<<'PHP'
            /* © Acme */
            namespace App;
            PHP];
        yield 'a configuration file' => ['license_header', <<<'PHP'
            return static function (array $config): array {
                return [Foo::class => new class {}, 'on' => $config];
            };
            PHP];
        yield 'a script' => ['license_header', <<<'PHP'
            require 'vendor/autoload.php';

            echo Foo::class;
            PHP];
        yield 'one-line docblocks' => ['phpdoc_one_line', <<<'PHP'
            /** A. */ // !
            final class A {
                /** {@inheritdoc} */ // !
                public function a() {}
                /** @return int[] */ // !
                #[\Deprecated]
                // A comment.
                final protected static function &list() {}
            }
            /** @internal */ // !
            #[Foo]
            readonly class B {}
            /** C. */ // !
            interface C {}
            /** D. */ // !
            trait D {}
            /** E. */ // !
            enum E {}
            /** F. */ // !
            function f() {}
            PHP];
        yield 'docblocks that may take one line' => ['phpdoc_one_line', <<<'PHP'
            /**
             * A.
             */
            final class A {
                /** @var int */
                public $a;
                /** B. */
                public const B = 1;
                /** C. */
                use SomeTrait;
            }
            /** @var int $d */
            $d = 1;
            /** E. */
            $e = function () {};
            /** F. */
            $f = static fn () => 1;
            /** G. */
            $g = new class {};
            /** H. */
            /*
             * Only the nearest docblock belongs to the function.
             */
            /**
             * I.
             */
            function i() {}
            enum J {
                /** K. */
                case K;
            }
            PHP];
    }

    #[DataProvider('cases')]
    public function testTheRuleReportsTheMarkedLines(string $rule, string $code): void
    {
        $source = "<?php\n\n".$code."\n";
        $marked = [];
        foreach (explode("\n", $source) as $number => $line) {
            if (str_ends_with($line, '// !')) {
                $marked[] = $number + 1;
            }
        }

        $lines = (new MagoWorkspace())->lines(['Example' => $source], '8.5', ['symfony/'.$rule])['Example'];
        sort($lines);

        self::assertSame($marked, $lines);
    }

    /** @return iterable<string, array{string, string, int}> the rule, the code and the line reported */
    public static function casesOverSeveralLines(): iterable
    {
        yield 'a heredoc with a value' => ['exception_message_sprintf', <<<'PHP'
            throw new \RuntimeException(<<<TXT
                Cannot read $path.
                TXT);
            PHP, 3];
        yield 'a heredoc without a dot' => ['exception_message_dot', <<<'PHP'
            throw new \RuntimeException(<<<'TXT'
                Cannot read the file
                TXT);
            PHP, 3];
        yield 'an indented nowdoc of two lines without a dot' => ['exception_message_dot', <<<'PHP'
            throw new \LogicException(<<<'TXT'
                The option is missing
                and nothing replaces it
                TXT);
            PHP, 3];
        yield 'a shape over several lines' => ['phpdoc_reference_types', <<<'PHP'
            /**
             * @return array{
             *     a: int,
             * }
             */
            function a() {}
            PHP, 4];
    }

    /** Where a marker at the end of the line would change the code. */
    #[DataProvider('casesOverSeveralLines')]
    public function testTheRuleReportsWhereItStarts(string $rule, string $code, int $line): void
    {
        $lines = (new MagoWorkspace())->lines(['Example' => "<?php\n\n".$code."\n"], '8.5', ['symfony/'.$rule])['Example'];

        self::assertSame([$line], $lines);
    }
}
