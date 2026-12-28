<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/**
 * What the preset and the README rely on Mago itself to get right: the
 * formatter, and the built-in rules they name. A release that changes it fails
 * here.
 */
final class MagoBehaviourTest extends TestCase
{
    #[DataProvider('formatted')]
    public function testTheFormatterWritesCodeThatMeansTheSame(string $expected, string $code): void
    {
        $formatted = (new MagoWorkspace())->format(['case' => $code], '8.3')['case'];

        \PhpToken::tokenize($formatted, TOKEN_PARSE);
        self::assertSame($expected, $formatted);
    }

    /** @return iterable<string, array{string, string}> the expected code and the code */
    public static function formatted(): iterable
    {
        yield 'a closing tag after an import' => ["<?php\n\nuse A\\B;\n", "<?php\nuse A\\B ?>\n"];
        yield 'a closing tag after a namespace' => ["<?php\n\nnamespace A;\n", "<?php\nnamespace A ?>\n"];
        yield 'a closing tag after a constant' => ["<?php\n\nconst A = 1;\n", "<?php\nconst A = 1 ?>\n"];
        yield 'a closing tag after the last of two imports' => ["<?php\n\nuse Z;\nuse A;\n", "<?php\nuse Z;\nuse A ?>\n"];
        yield 'a `//` comment before the final tag' => ["<?php\n\nnew B();\nuse A\\B; // c\n", "<?php\nnew B();\nuse A\\B // c ?>\n"];
        yield 'a `#` comment before the final tag' => ["<?php\n\nnew B();\nuse A\\B; // c\n", "<?php\nnew B();\nuse A\\B # c ?>\n"];
        yield 'a comment after an alias' => ["<?php\n\nnew B();\nuse A\\B as B; // c\n", "<?php\nnew B();\nuse A\\B as B // c ?>\n"];
        yield 'a comment after two imports in one `use`' => ["<?php\n\nnew B(new D());\nuse A\\B;\nuse C\\D; // c\n", "<?php\nnew B(new D());\nuse A\\B, C\\D // c ?>\n"];
        yield 'a comment after two imported functions' => ["<?php\n\nb(d());\nuse function A\\b;\nuse function C\\d; // c\n", "<?php\nb(d());\nuse function A\\b, C\\d // c ?>\n"];
        yield 'a comment on the line of the final tag alone' => ["<?php\n\nnew B();\nuse A\\B; // c\n", "<?php\nnew B();\nuse A\\B\n// c ?>\n"];
        yield 'a class named like a constant' => ["<?php\n\n\$a = new False();\n", "<?php\n\$a = new False;\n"];
        yield 'a negated number before a dot' => ["<?php\n\n\$a = (-1).'px';\n", "<?php\n\$a = -(1).'px';\n"];
    }

    #[DataProvider('lineCommentsBeforeTheFinalClosingTag')]
    public function testLintFixUntilItSettlesThenFormatWritesValidCode(string $expected, string $code): void
    {
        $mago = new MagoWorkspace();
        $written = $mago->inDirectory(['case' => $code], '8.3', static function (string $directory) use ($mago): void {
            $file = $directory.'/src/case.php';
            for ($pass = 0; $pass < 6; ++$pass) {
                $before = file_get_contents($file);
                $mago->mago($directory, ['lint', '--fix']);
                if (file_get_contents($file) === $before) {
                    $mago->mago($directory, ['format']);

                    return;
                }
            }

            self::fail('Fixes do not settle.');
        })['case'];

        \PhpToken::tokenize($written, TOKEN_PARSE);
        self::assertSame($expected, $written);
    }

    /** @return iterable<string, array{string, string}> the expected code and the code */
    public static function lineCommentsBeforeTheFinalClosingTag(): iterable
    {
        $one = "<?php\n\nnew B();\nuse A\\B; // c\n";
        yield '`//` after an import' => [$one, "<?php\nnew B();\nuse A\\B // c ?>\n"];
        yield '`#` after an import' => [$one, "<?php\nnew B();\nuse A\\B # c ?>\n"];
        yield 'an alias' => [$one, "<?php\nnew B();\nuse A\\B as B // c ?>\n"];
        yield 'two imports in one `use`' => ["<?php\n\nnew B(new D());\nuse A\\B;\nuse C\\D; // c\n", "<?php\nnew B(new D());\nuse A\\B, C\\D // c ?>\n"];
        yield 'two imported functions' => ["<?php\n\nb(d());\nuse function A\\b;\nuse function C\\d; // c\n", "<?php\nb(d());\nuse function A\\b, C\\d // c ?>\n"];
        yield 'a comment on the line of the tag alone' => ["<?php\n\nnew B();\nuse A\\B;\n\n// c\n", "<?php\nnew B();\nuse A\\B\n// c ?>\n"];
    }

    /** @param list<string> $safety */
    #[DataProvider('builtInRules')]
    public function testABuiltInRuleWritesOrLeaves(string $rule, array $safety, string $expected, string $code): void
    {
        $fixed = (new MagoWorkspace())->fix(['case' => "<?php\n{$code}\n"], '8.3', [$rule], $safety)['case'];

        self::assertSame("<?php\n{$expected}\n", $fixed);
    }

    /** @return iterable<string, array{string, list<string>, string, string}> */
    public static function builtInRules(): iterable
    {
        $all = ['--potentially-unsafe'];
        yield 'a `$` before a name stays apart from it' => ['no-redundant-string-concat', $all, '$a = "$" . "name";', '$a = "$" . "name";'];
        yield 'a function declared in an `else` stays there' => ['no-redundant-else', $all, 'if ($a) { return; } else { function f() {} }', 'if ($a) { return; } else { function f() {} }'];
        yield 'a property a trait may declare is left' => ['no-protected-in-final', [], 'final class A { use B; protected $b; }', 'final class A { use B; protected $b; }'];
        yield 'a string offset is left' => ['use-compound-assignment', [], '$s[0] = $s[0] . $a;', '$s[0] = $s[0] . $a;'];
        yield 'an index that counts is left' => ['use-compound-assignment', [], '$a[$i++] = $a[$i++] + 1;', '$a[$i++] = $a[$i++] + 1;'];
        yield 'the return type of a closure is left' => ['prefer-self-return-type', [], 'class A { function f() { return function (): A {}; } }', 'class A { function f() { return function (): A {}; } }'];
    }

    public function testNoShortOpeningTagKeepsTheSpaceAfterPhp(): void
    {
        $fixed = (new MagoWorkspace())->fix(['case' => "<?echo 1;\n"], '8.3', ['no-short-opening-tag'], [])['case'];

        self::assertSame("<?php echo 1;\n", $fixed);
    }

    public function testNoIsNullKeepsTheSpaceAfterAKeyword(): void
    {
        $fixed = (new MagoWorkspace())->fix(['case' => "<?php\nreturn!is_null(\$a);\n"], '8.3', ['no-is-null'], [])['case'];

        self::assertSame("<?php\nreturn null !== \$a;\n", $fixed);
    }
}
