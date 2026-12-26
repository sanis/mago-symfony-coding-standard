<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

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
}
