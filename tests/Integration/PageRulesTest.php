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
}
