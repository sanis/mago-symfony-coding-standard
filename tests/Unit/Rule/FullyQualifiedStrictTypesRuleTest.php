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

    /** The pattern that finds the types gives up on this one. */
    public function testLeavesADocBlockWithADeepUnfinishedShape(): void
    {
        $shape = 'array{page: int, limit: int, filter: array{status: string, from: string, customer: array{id: int, name: string, address: array{city: string, zip: string, country: array{code: string, name: string, region: array{id: int, name: string, geo: }}}}}}';

        $this->assertAccepts(
            "<?php\nnamespace N;\nclass C\n{\n    /**\n     * Finds them.\n     *\n     * @param $shape \$query\n     *\n     * @return list<\$this>\n     */\n    public function f(\$query) {}\n}\n",
        );
    }

    /** `resource` is a class like any other to PHP. PHP-CS-Fixer shortens it. */
    public function testKeepsTheBackslashOfAGlobalClassCalledResource(): void
    {
        $this->assertAccepts("<?php\nnamespace N;\nnew \\Resource();\n");
    }

    /** PHP-CS-Fixer writes `DateTime`, which is `Y\Date` here. */
    public function testReadsEveryAliasOfAClassImportedTwice(): void
    {
        $this->assertAccepts("<?php\nuse Y\\Date as DateTime;\nuse Y\\Date;\n\nnew \\DateTime();\nnew DateTime();\n");
    }

    public function testShortensABuiltInTypeWrittenWithABackslash(): void
    {
        $this->assertFixes(
            "<?php\nnamespace N;\n/** @param int \$a */\nfunction f(\$a) {}\n",
            "<?php\nnamespace N;\n/** @param \\int \$a */\nfunction f(\$a) {}\n",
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
