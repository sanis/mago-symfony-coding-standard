<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class FullyQualifiedStrictTypesRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'fully_qualified_strict_types';
    }

    public function testShortensTwoNamesImportedByOneStatement(): void
    {
        $this->assertFixes(
            "<?php\nnamespace N;\nuse X\\A, X\\B;\n/** @param A|B \$a */\nfunction f(\$a) {}\n",
            "<?php\nnamespace N;\nuse X\\A, X\\B;\n/** @param \\X\\A|\\X\\B \$a */\nfunction f(\$a) {}\n",
        );
    }

    /** PHP-CS-Fixer shortens this one, which then names another constant. */
    public function testLeavesTheNameOfAMemberBeforeADoubleColon(): void
    {
        $this->assertAccepts("<?php\nnamespace App;\nuse App\\Status as S;\necho Order::Status::LABEL;\n");
    }

    /** `B` names the template all through the class, also after `"$x}"`. */
    public function testReadsABracketInAStringAsText(): void
    {
        $this->assertAccepts(
            "<?php\nnamespace N;\nuse A\\B;\n/** @template B */\nclass C\n{\n    public function f(\$x) { return \"\$x}\"; }\n\n    /** @return \\A\\B */\n    public function g() {}\n}\n",
        );
    }
}
