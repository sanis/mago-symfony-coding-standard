<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\PhpCsFixerOracle;
use Sanis\MagoSymfony\Tests\Compatibility\SymfonyRuleSet;

final class NoEmptyPhpdocRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'no_empty_phpdoc';
    }

    public function testRemovesTheDocblockWithItsLine(): void
    {
        $this->assertFixes("<?php\nfoo();\n", "<?php\n/** */\nfoo();\n");
    }

    public function testKeepsTwoWordsApart(): void
    {
        $this->assertFixes("<?php\n\$a = new Foo();\n", "<?php\n\$a = new/** */Foo();\n");
    }

    public function testAddsNoSpaceAfterTheOpeningTag(): void
    {
        $this->assertFixes("<?php\nfoo();\n", "<?php\n/** */foo();\n");
    }

    #[DataProvider('keptApart')]
    public function testLeavesADocblockThatKeepsTokensApart(string $code): void
    {
        $mago = new MagoWorkspace();

        self::assertSame(0, $mago->report(['Case' => "<?php\n".$code."\n"], '8.3', ['symfony/'.$this->rule()])['Case']);
    }

    /** @return iterable<string, array{string}> code that reads as other tokens without the docblock */
    public static function keptApart(): iterable
    {
        yield 'a name that would turn into a cast' => ['(INT/** */) + 1;'];
        yield 'the same after the parenthesis' => ['(/** */INT) + 1;'];
        yield 'a cast with a space before the name' => ['( /** */INT ) + 1;'];
        yield 'a cast with a space after the name' => ['(INT /** */) + 1;'];
        yield 'a cast that would not parse' => ['f(INT/** */);'];
        yield 'the same before the name' => ['f(/** */INT);'];
        yield 'two pluses' => ['$a = $b+/** */+$c;'];
        yield 'a constant that would turn into a variable name' => ['echo "${a/** */}";'];
    }

    #[DataProvider('besideStrings')]
    public function testRemovesADocblockAfterAString(string $code, string $fixed): void
    {
        $this->assertFixes("<?php\n".$fixed."\n", "<?php\n".$code."\n");
    }

    /** @return iterable<string, array{string, string}> the code and the fixed one */
    public static function besideStrings(): iterable
    {
        yield 'after an indented heredoc' => ["\$a = <<<EOT\n  x\n  EOT/** */.'b';", "\$a = <<<EOT\n  x\n  EOT.'b';"];
        yield 'after a heredoc with a quote' => ["\$a = <<<EOT\nit's\nEOT;\nf(/** */\$a);", "\$a = <<<EOT\nit's\nEOT;\nf(\$a);"];
        yield 'after a string with a variable' => ['echo "a$b"/** */;', 'echo "a$b";'];
    }

    #[DataProvider('docblocksBesideAnotherFix')]
    public function testKeepsWordsApartBesideAnotherFix(string $docblocks): void
    {
        $rules = ['symfony/'.$this->rule(), 'symfony/is_null'];
        $fixed = (new MagoWorkspace())->fix(['Case' => "<?php\nreturn".$docblocks."!is_null(\$a);\n"], '8.3', $rules, safety: ['--potentially-unsafe'])['Case'];

        self::assertSame("<?php\nreturn null !== \$a;\n", $fixed);
    }

    /** @return iterable<string, array{string}> */
    public static function docblocksBesideAnotherFix(): iterable
    {
        yield 'one docblock' => ['/** */'];
        yield 'two that touch' => ['/** *//** */'];
    }

    #[DataProvider('trailingSpaces')]
    public function testKeepsTheLineBreakAfterTrailingSpaces(string $code): void
    {
        $expected = (new PhpCsFixerOracle(new SymfonyRuleSet()))->fix($this->rule(), $code);

        $this->assertFixes($expected, $code);
    }

    /** @return iterable<string, array{string}> */
    public static function trailingSpaces(): iterable
    {
        yield 'after code' => ["<?php\nfoo(); \n/** */\nbar();\n"];
        yield 'on a blank line' => ["<?php\nfoo();\n \n/** */\nbar();\n"];
    }

    /** A project may turn `no-empty-comment` on, which deletes the docblock too. */
    #[DataProvider('besideTheBuiltInRule')]
    public function testFixesBesideTheBuiltInRule(string $expected, string $code): void
    {
        $rules = ['no-empty-comment', 'symfony/'.$this->rule()];

        self::assertSame($expected, (new MagoWorkspace())->fix(['Case' => $code], '8.1', $rules, safety: [])['Case']);
    }

    /** @return iterable<string, array{string, string}> the expected code and the code */
    public static function besideTheBuiltInRule(): iterable
    {
        $oracle = new PhpCsFixerOracle(new SymfonyRuleSet());
        $lines = [
            'alone on its line' => "<?php\nfoo();\n/** */\nbar();\n",
            'indented' => "<?php\nclass A\n{\n    public \$a;\n    /** */\n    public \$b;\n}\n",
            'after trailing spaces' => "<?php\nfoo(); \n/** */\nbar();\n",
        ];
        foreach ($lines as $name => $code) {
            yield $name => [$oracle->fix('no_empty_phpdoc', $code), $code];
        }

        // PHP-CS-Fixer writes `newFoo()` here; the port keeps the words apart.
        yield 'between two words' => ["<?php\n\$a = new Foo();\n", "<?php\n\$a = new/** */Foo();\n"];
    }

    #[DataProvider('docBlockLines')]
    public function testReportsTheLineOfTheDocblock(int $line, string $code): void
    {
        $lines = (new MagoWorkspace())->lines(['Case' => $code], '8.1', ['symfony/'.$this->rule()]);

        self::assertSame([$line], $lines['Case']);
    }

    /** @return iterable<string, array{int, string}> the line the docblock is on, and the code */
    public static function docBlockLines(): iterable
    {
        yield 'after the opening tag' => [2, "<?php\n/** */\nfoo();\n"];
        yield 'after blank lines' => [6, "<?php\nfunction a(): void {}\n\n\n\n/** */\nfoo();\n"];
        yield 'in a class' => [6, "<?php\nclass A\n{\n    private int \$a;\n\n    /** */\n    private int \$b;\n}\n"];
        yield 'after trailing spaces' => [3, "<?php\nfoo(); \n/** */\nbar();\n"];
        yield 'below a pragma of another statement' => [
            5,
            "<?php\n\$a = 1; // @mago-ignore lint:symfony/no_empty_phpdoc\n\n\n/** */\nfoo();\n",
        ];
    }
}
