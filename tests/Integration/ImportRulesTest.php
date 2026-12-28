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

    #[DataProvider('filesForTheShippedConfiguration')]
    public function testTheShippedConfigurationSettlesAsPhpCsFixerDoes(string $expected, string $input): void
    {
        $result = (new MagoWorkspace())->recipe(['A' => $input], '8.1');

        self::assertSame($expected, $result['A']);
    }

    /** @return iterable<string, array{string, string}> the expected code and the code */
    public static function filesForTheShippedConfiguration(): iterable
    {
        $file = static fn (string $imports, string $signature, string $body): string => "<?php\n\nnamespace N;\n\n$imports\n\nclass A\n{\n    public function f$signature\n    {\n        $body\n    }\n}\n";

        $imports = "use App\\Config;\nuse PDO;";
        yield 'a condition Mago turns around' => [
            $file('use App\\Config;', '(): bool', 'return \\PDO::FETCH_ASSOC === Config::$mode;'),
            $file($imports, '(): bool', 'return Config::$mode === PDO::FETCH_ASSOC;'),
        ];

        $body = "// trim the name\n        return trim(\$a);";
        yield 'an imported function a comment names' => [
            $file('use function trim;', '($a): string', str_replace('trim($a)', '\\trim($a)', $body)),
            $file('use function trim;', '($a): string', $body),
        ];

        $body = 'return [array_map(trim(...), $b), trim($a)];';
        // PHP-CS-Fixer writes `\trim($a)`, and drops that backslash when it runs again.
        yield 'an imported function that is also passed on' => [
            str_replace("N;\n\n\n\n", "N;\n\n", $file('', '($a, $b): array', str_replace('trim(...)', '\\trim(...)', $body))),
            $file('use function trim;', '($a, $b): array', $body),
        ];

        $method = $file('use Resource;', '($a): object', 'return new Resource();');
        $documented = static fn (string $type): string => str_replace('    public function', "    /** @param $type \$a */\n    public function", $method);
        yield 'a type another rule respells as `resource`' => [
            $documented('\\resource'),
            $documented('Resource'),
        ];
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
        $global = static fn (string $import, string $code): string => "<?php\n\nnamespace A;\n\nuse $import;\n\n$code\n";
        yield 'a `@see` tag, where no backslash is written' => [
            $global('DateTime', "/**\n * As {@see DateTime} does.\n *\n * @see DateTime::format()\n */\n\$a = 1;"),
            $global('DateTime', "/**\n * As {@see \\DateTime} does.\n *\n * @see \\DateTime::format()\n */\n\$a = 1;"),
        ];
        yield 'nor in a prefixed tag' => [
            $global('DateTime', "/**\n * @phpstan-param DateTime \$a\n * @psalm-return DateTime\n */\nfunction f(\$a) {}"),
            $global('DateTime', "/**\n * @phpstan-param \\DateTime \$a\n * @psalm-return \\DateTime\n */\nfunction f(\$a) {}"),
        ];
        yield 'nor in an inline tag' => [
            $global('DateTime', '/** As {@var DateTime} does. */'),
            $global('DateTime', '/** As {@var \\DateTime} does. */'),
        ];
        yield 'nor after the first name an interface extends' => [
            $global('Countable', "interface I extends B, Countable\n{\n}"),
            $global('Countable', "interface I extends B, \\Countable\n{\n}"),
        ];
        yield 'nor before the `::` of a constant in a docblock' => [
            $global('PDO', "/** @param list<PDO::FETCH_*>|\\PDO \$mode */\nfunction f(\$mode) {}"),
            $global('PDO', "/** @param list<\\PDO::FETCH_*>|\\PDO \$mode */\nfunction f(\$mode) {}"),
        ];
        yield 'nor before the `:` of a condition in a docblock' => [
            $global('PDO', "/** @return (\$a is int ? int|PDO: int) */\nfunction f(\$a) {}"),
            $global('PDO', "/** @return (\$a is int ? int|\\PDO: int) */\nfunction f(\$a) {}"),
        ];
        yield 'an import a class called `Resource` still needs' => [
            $global('Resource', 'new Resource();'),
            $global('Resource', 'new \\Resource();'),
        ];
        yield 'and one only a `@see` of it needs' => [
            $global('Resource', "/** @see Resource */\n\$a = 1;"),
            $global('Resource', "/** @see \\Resource */\n\$a = 1;"),
        ];
        yield 'the type `resource` keeps the backslash the other rule writes' => [
            $global('Resource', "/** @param \\resource \$a */\nfunction f(\$a) { return new Resource(); }"),
            $global('Resource', "/** @param resource \$a */\nfunction f(\$a) { return new Resource(); }"),
        ];
        yield 'an aliased global import is used to shorten' => [
            "<?php\nnamespace A;\n\nuse DateTime as DT;\n\nnew DT();\n",
            "<?php\nnamespace A;\n\nuse DateTime as DT;\n\nnew \\DateTime();\n",
        ];
        yield 'an import before a closing tag' => [
            '<?php ?>',
            '<?php use A\\B?>',
        ];
    }
}
