<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/** The import and class name rules run together, which the harness never does. */
final class ImportRulesTest extends TestCase
{
    private const RULES = [
        'symfony/fully_qualified_strict_types',
        'symfony/global_namespace_import',
        'symfony/no_leading_import_slash',
        'symfony/no_unneeded_import_alias',
        'symfony/no_unused_imports',
        'symfony/ordered_imports',
        'symfony/single_import_per_statement',
        'symfony/single_line_after_imports',
    ];

    #[DataProvider('files')]
    public function testFixesAsPhpCsFixerDoes(string $expected, string $input): void
    {
        $result = (new MagoWorkspace())->fix(['Case' => $input], '8.1', self::RULES, safety: []);

        self::assertSame($expected, $result['Case']);
    }

    /** Mago's own sorting puts `Constraints as Assert` first, PHP-CS-Fixer's puts it last. */
    public function testTheFormatterLeavesTheOrderOfImports(): void
    {
        $code = <<<'PHP'
            <?php

            namespace App\Entity;

            use Symfony\Component\Validator\Constraints as Assert;
            use Symfony\Component\Validator\Constraints\All;

            class Post
            {
                #[All([new Assert\NotBlank()])]
                private array $tags = [];
            }

            PHP;
        $expected = str_replace(
            "Constraints as Assert;\nuse Symfony\\Component\\Validator\\Constraints\\All;",
            "Constraints\\All;\nuse Symfony\\Component\\Validator\\Constraints as Assert;",
            $code,
        );
        $mago = new MagoWorkspace();

        $result = $mago->recipe(['Post' => $code], '8.1')['Post'];

        self::assertSame($expected, $result);
        self::assertSame($expected, $mago->format(['Post' => $result], '8.1')['Post']);
        self::assertSame(0, $mago->report(['Post' => $result], '8.1', ['symfony/ordered_imports'])['Post']);
    }

    /** Mago hands the extension files with syntax errors too. */
    #[DataProvider('unfinishedFiles')]
    public function testAnUnfinishedFileDoesNotStopTheOthers(string $code): void
    {
        $sources = ['Unfinished' => $code, 'Finished' => "<?php\nuse B;\nuse A;\n\nnew A(new B());\n"];

        self::assertSame(1, (new MagoWorkspace())->report($sources, '8.1', self::RULES)['Finished']);
    }

    /** @return iterable<string, array{string}> */
    public static function unfinishedFiles(): iterable
    {
        yield 'a group that is not closed' => ["<?php\nuse A\\{B, C;\n\nreturn [];\n"];
        yield 'no `;` after a group' => ["<?php\nuse X\\{A, B}\nuse C;\n"];
        yield 'a `use` in a group' => ["<?php\nuse A\\{B, use C};\n"];
        yield 'a namespace that ends with the file' => ["<?php\nuse A\\B;\nnamespace B\n"];
        yield 'a doubled modifier' => ["<?php\nuse B;\nuse A;\n\nclass C { public public function a() {} }\n"];
    }

    /** An import without its `;` must not take the code after it along. */
    #[DataProvider('unfinishedImports')]
    public function testAnUnfinishedImportKeepsItsCode(string $code): void
    {
        $result = (new MagoWorkspace())->fix(['Case' => $code], '8.1', self::RULES, safety: []);

        self::assertSame($code, $result['Case']);
    }

    /** @return iterable<string, array{string}> */
    public static function unfinishedImports(): iterable
    {
        yield 'before a `return`' => ["<?php\nuse A\\B\n\nreturn [B::class => ['all' => true]];\n"];
        yield 'before a `require_once`' => ["<?php\nuse App\\Kernel\n\nrequire_once 'autoload.php';\n"];
        yield 'before an assignment' => ["<?php\nuse A\\B\n\n\$x = new B();\n"];
        yield 'a group' => ["<?php\nuse A\\{B, C}\n\nreturn [1];\n"];
        yield 'before a constant' => ["<?php\nuse A\\B\nFOO;\n"];
        yield 'before a finished import' => ["<?php\nuse A\\B\nuse A\\C;\n\nnew B();\n"];
    }

    /** @return iterable<string, array{string, string}> the expected code and the code */
    public static function files(): iterable
    {
        yield 'an import only a fully qualified name needs stays' => [
            "<?php\nnamespace A;\n\nuse B\\Foo;\n\nnew Foo();\n",
            "<?php\nnamespace A;\n\nuse B\\Foo;\n\nnew \\B\\Foo();\n",
        ];
        yield 'and one only a fully qualified docblock needs' => [
            "<?php\nnamespace A;\n\nuse B\\Foo;\n\n/** @var Foo \$a */\n\$a = 1;\n",
            "<?php\nnamespace A;\n\nuse B\\Foo;\n\n/** @var \\B\\Foo \$a */\n\$a = 1;\n",
        ];
        yield 'a global import is removed, not used to shorten' => [
            "<?php\nnamespace A;\n\n\nnew \\DateTime();\nnew \\DateTime();\n",
            "<?php\nnamespace A;\n\nuse DateTime;\n\nnew \\DateTime();\nnew DateTime();\n",
        ];
        yield 'all import rules on one block' => [
            "<?php\nnamespace A;\n\nuse B\\Bar;\nuse B\\Foo;\n\nnew Foo(new Bar());\n",
            "<?php\nnamespace A;\n\nuse \\B\\Foo, B\\Unused;\nuse B\\{Bar};\nnew Foo(new Bar());\n",
        ];
        yield 'an aliased global import is used to shorten' => [
            "<?php\nnamespace A;\n\nuse DateTime as DT;\n\nnew DT();\n",
            "<?php\nnamespace A;\n\nuse DateTime as DT;\n\nnew \\DateTime();\n",
        ];
        yield 'an import before a closing tag' => [
            '<?php ?>',
            "<?php use A\\B?>",
        ];
    }
}
