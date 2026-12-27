<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

final class ModifierKeywordsRuleTest extends TestCase
{
    /**
     * `no_empty_comment` runs beside it, which must not join the words a comment
     * keeps apart.
     *
     * @return iterable<string, array{string, string}> the member and the fixed one
     */
    public static function emptyCommentsBetweenWords(): iterable
    {
        yield 'before `static`' => ['public/* */static $bar;', 'public static $bar;'];
        yield 'after `static`' => ['static/* */public $bar;', 'public static $bar;'];
        yield 'before a type' => ['public/**/int $bar;', 'public int $bar;'];
        yield 'before the type of a readonly property' => ['public readonly/**/int $bar;', 'public readonly int $bar;'];
        yield 'before `function`' => ['public/**/function f() {}', 'public function f() {}'];
        yield 'before `const`' => ['final/**/const A = 1;', 'final public const A = 1;'];
    }

    #[DataProvider('emptyCommentsBetweenWords')]
    public function testKeepsWordsApartBesideNoEmptyComment(string $member, string $fixed): void
    {
        $code = "<?php\nclass Foo { $member }\n";
        $result = (new MagoWorkspace())->fix(['Case' => $code], '8.3', ['symfony/no_empty_comment', 'symfony/modifier_keywords'])['Case'];

        self::assertSame($fixed, trim((string) preg_replace('/\s+/', ' ', substr($result, strlen("<?php\nclass Foo {"), -2))));
    }

    public function testKeepsAComment(): void
    {
        $mago = new MagoWorkspace();

        self::assertSame(
            "<?php\nclass Foo { /* a *//* b */public static \$bar; }\n",
            $mago->fix(['Case' => "<?php\nclass Foo { public/* a *//* b */static \$bar; }\n"], '8.1', ['symfony/modifier_keywords'])['Case'],
        );
    }
}
