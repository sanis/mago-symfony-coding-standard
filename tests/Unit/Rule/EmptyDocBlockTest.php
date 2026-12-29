<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

final class EmptyDocBlockTest extends TestCase
{
    private const TAGS = 'symfony/no_superfluous_phpdoc_tags';
    private const EMPTY = 'symfony/no_empty_phpdoc';

    public function testRemovesTheLastTagAndItsCommentInOnePass(): void
    {
        $source = <<<'PHP'
            <?php
            class Example
            {
                /** @var */
                private ?string $other;
                /** @var mixed */
                private $mixed;
                public function __construct($value, /** @var */ private ?string $name = null) {}
            }
            PHP;

        $expected = <<<'PHP'
            <?php
            class Example
            {
                private ?string $other;
                private $mixed;
                public function __construct($value, private ?string $name = null) {}
            }
            PHP;

        $rules = [self::TAGS, self::EMPTY];
        $mago = new MagoWorkspace();
        self::assertSame([$expected], $mago->passes($source, '8.3', $rules));
        self::assertSame([], $mago->passes($source, '8.3', [self::EMPTY]));
        self::assertSame([str_replace(['@var mixed', '@var'], '', $source)], $mago->passes($source, '8.3', [self::TAGS]));

        $mixed = new MagoWorkspace(environment: ['SYMFONY_CS_NO_SUPERFLUOUS_PHPDOC_TAGS_ALLOW_MIXED' => 'true']);
        $expected = str_replace('private $mixed;', "/** @var mixed */\n    private \$mixed;", $expected);
        self::assertSame([$expected], $mixed->passes($source, '8.3', $rules));
    }

    public function testKeepsDescriptionsTypesOtherTagsAndIndentation(): void
    {
        $source = <<<'PHP'
            <?php
            class Example
            {
                public function __construct(
                    /**
                     * @var string
                     */
                    private ?string $name,
                    /** @var non-empty-string */
                    private string $id,
                    /** @var string Display label */
                    private string $label,
                    /**
                     * Visible to callers.
                     * @var int
                     * @deprecated
                     */
                    private int $count,
                ) {}
            }
            PHP;
        $expected = str_replace(["        /**\n         * @var string\n         */\n", "         * @var int\n"], '', $source);

        self::assertSame([$expected], (new MagoWorkspace())->passes($source, '8.3', [self::TAGS, self::EMPTY]));
    }

    public function testKeepsTheDeclarationIndentationAndLineEndings(): void
    {
        $source = "<?php\r\nclass C {\r\n\t/** @var */  \r\n\t\tprivate string \$name;\r\n}\r\n";
        $expected = "<?php\r\nclass C {\r\n\t\tprivate string \$name;\r\n}\r\n";

        self::assertSame([$expected], (new MagoWorkspace())->passes($source, '8.3', [self::TAGS, self::EMPTY]));
    }

    #[DataProvider('otherTags')]
    public function testCleansUpOtherRemovedTags(string $rule, string $tag, string $declaration, string $expected): void
    {
        $source = "<?php\n/**\n * @$tag\n */\n".$declaration;
        self::assertSame(["<?php\n".$expected], (new MagoWorkspace())->passes($source, '8.3', ['symfony/'.$rule, self::EMPTY]));
    }

    /** @return iterable<string, array{string, string, string, string}> */
    public static function otherTags(): iterable
    {
        yield 'access' => ['phpdoc_no_access', 'access public', 'class C {}', 'class C {}'];
        yield 'package' => ['phpdoc_no_package', 'package X', 'class C {}', 'class C {}'];
        yield 'inheritance' => ['phpdoc_no_useless_inheritdoc', 'inheritdoc', 'class C {}', 'class C {}'];
        yield 'readonly' => ['phpdoc_readonly_class_comment_to_keyword', 'readonly', 'class C {}', 'readonly class C {}'];
        yield 'attribute' => ['php_unit_attributes', 'group slow', 'class FooTest extends TestCase {}', "#[\\PHPUnit\\Framework\\Attributes\\Group('slow')]\nclass FooTest extends TestCase {}"];
    }

    public function testKeepsTheMethodRenameWithTheRemoval(): void
    {
        $source = '<?php class FooTest extends TestCase { /** @test */ public function foo() {} }';
        $expected = '<?php class FooTest extends TestCase { public function testFoo() {} }';
        self::assertSame([$expected], (new MagoWorkspace())->passes($source, '8.3', ['symfony/php_unit_test_annotation', self::EMPTY]));
    }
}
