<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

final class EmptyDocBlockTest extends TestCase
{
    private const TAGS = 'symfony/no_superfluous_phpdoc_tags';
    private const EMPTY = 'symfony/no_empty_phpdoc';

    public function testRemovesTheLastTagAndItsCommentInOnePass(): void
    {
        $source = '<?php class Example { public function __construct($value, /** @var */ private ?string $name = null) {} }';
        $expected = '<?php class Example { public function __construct($value, private ?string $name = null) {} }';

        $mago = new MagoWorkspace();
        self::assertSame([$expected], $mago->passes($source, '8.3', [self::TAGS]));
        self::assertSame([$expected], $mago->passes($source, '8.3', [self::TAGS, self::EMPTY]));
        self::assertSame([], $mago->passes($source, '8.3', [self::EMPTY]));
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
                    #[Name] private ?string $name,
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

        self::assertSame([$expected], (new MagoWorkspace())->passes($source, '8.3', [self::TAGS]));
    }

    public function testKeepsTheDeclarationIndentationAndLineEndings(): void
    {
        $source = "<?php\r\nclass C {\r\n\tpublic function __construct(\r\n\t/** @var */  \r\n\t\tprotected string \$name,\r\n\t) {}\r\n}\r\n";
        $expected = "<?php\r\nclass C {\r\n\tpublic function __construct(\r\n\t\tprotected string \$name,\r\n\t) {}\r\n}\r\n";

        self::assertSame([$expected], (new MagoWorkspace())->passes($source, '8.3', [self::TAGS, self::EMPTY]));
    }

    public function testRespectsAllowMixedAndLeavesExistingEmptyCommentsAlone(): void
    {
        $source = '<?php class C { public function __construct(/** @var mixed */ public $a, #[Name] /** @var */ private $b, /** */ public $c) {} }';
        $expected = '<?php class C { public function __construct(public $a, #[Name] private $b, /** */ public $c) {} }';
        $allowed = '<?php class C { public function __construct(/** @var mixed */ public $a, #[Name] private $b, /** */ public $c) {} }';

        $mixed = new MagoWorkspace(environment: ['SYMFONY_CS_NO_SUPERFLUOUS_PHPDOC_TAGS_ALLOW_MIXED' => 'true']);
        self::assertSame([$expected], (new MagoWorkspace())->passes($source, '8.3', [self::TAGS]));
        self::assertSame([$allowed], $mixed->passes($source, '8.3', [self::TAGS]));
    }

    public function testKeepsTouchingModifiersApart(): void
    {
        $source = '<?php class C { public function __construct(private/** @var */readonly string $a, public/** @var *//** @var */readonly int $b) {} }';
        $expected = '<?php class C { public function __construct(private readonly string $a, public readonly int $b) {} }';

        self::assertSame([$expected], (new MagoWorkspace())->passes($source, '8.3', [self::TAGS]));
    }

    public function testLeavesOrdinaryPropertyAndConstructorBlocksForNoEmptyPhpdoc(): void
    {
        $source = '<?php class C { /** @var */ private $a; /** @param int $b */ public function __construct(public int $b) {} }';
        $expected = '<?php class C { /**  */ private $a; /**  */ public function __construct(public int $b) {} }';

        self::assertSame([$expected], (new MagoWorkspace())->passes($source, '8.3', [self::TAGS]));
    }

    public function testKeepsReturnSeparateFromASwappedOperand(): void
    {
        $rules = [self::TAGS, self::EMPTY, 'symfony/yoda_style'];
        $source = '<?php return/** @var */$a === null;';

        self::assertSame(['<?php return null === $a;'], (new MagoWorkspace())->fix([$source], '8.3', $rules, safety: []));
    }
}
