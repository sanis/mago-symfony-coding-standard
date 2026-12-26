<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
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
}
