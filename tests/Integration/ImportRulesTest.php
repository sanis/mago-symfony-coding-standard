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
        yield 'an import before a closing tag' => [
            '<?php ?>',
            "<?php use A\\B?>",
        ];
    }
}
