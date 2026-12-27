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
