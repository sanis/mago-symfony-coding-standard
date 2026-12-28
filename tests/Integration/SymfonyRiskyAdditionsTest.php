<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/** `void_return` and `declare_strict_types`, beyond PHP-CS-Fixer's cases. */
final class SymfonyRiskyAdditionsTest extends TestCase
{
    public function testVoidReturnAndTestVoidReturnDoNotAskForOppositeThings(): void
    {
        $sources = [
            'test' => <<<'PHP'
                <?php

                namespace App\Tests;

                use PHPUnit\Framework\TestCase;

                class SomeTest extends TestCase
                {
                    public function testSomething()
                    {
                    }

                    private function arrange()
                    {
                    }
                }

                PHP,
            'helper' => <<<'PHP'
                <?php

                namespace App\Tests;

                class Helper
                {
                    public function arrange()
                    {
                    }
                }

                PHP,
        ];
        $rules = ['symfony/void_return', 'symfony/test_void_return', 'symfony/test_helper_void_return'];
        $fixed = (new MagoWorkspace())->fix($sources, '8.3', $rules);

        self::assertSame($sources['test'], $fixed['test']);
        self::assertStringContainsString('public function arrange(): void', $fixed['helper']);
        self::assertSame(['test' => 0, 'helper' => 0], (new MagoWorkspace())->report($fixed, '8.3', $rules));
    }

    public function testVoidReturnAddsOnlyWhatCompiles(): void
    {
        $source = <<<'PHP'
            <?php

            use function strlen;

            class A
            {
                public function __toString()
                {
                    throw new \LogicException();
                }

                public function &reference()
                {
                }

                public function generator()
                {
                    new class(yield 1) {
                    };
                }

                public function declares()
                {
                    class B
                    {
                        public function one()
                        {
                            return 1;
                        }
                    }
                }

                public function plain()
                {
                    new class {
                        public function one(): int
                        {
                            return 1;
                        }
                    };
                }
            }

            PHP;
        $expected = str_replace('function plain()', 'function plain(): void', $source);

        self::assertSame($expected, (new MagoWorkspace())->fix(['Case' => $source], '8.3', ['symfony/void_return'])['Case']);
    }

    public function testVoidReturnLeavesWhatAnotherRuleRenamesToAConstructor(): void
    {
        $sources = [
            'renamed' => "<?php\n\nclass Foo\n{\n    public function Foo(\$a)\n    {\n        \$this->a = \$a;\n    }\n}\n",
            'replaced' => "<?php\n\nclass Bar\n{\n    public function __construct(\$a)\n    {\n        \$this->Bar(\$a);\n    }\n\n    public function Bar(\$a)\n    {\n        \$this->a = \$a;\n    }\n}\n",
            // A Cyrillic es.
            'lookalike' => "<?php\n\nnamespace App;\n\nclass Baz\n{\n    public function __\u{0441}onstruct()\n    {\n    }\n}\n",
            'namespaced' => "<?php\n\nnamespace App;\n\nclass Qux\n{\n    public function Qux()\n    {\n    }\n}\n",
        ];
        $rules = ['symfony/void_return', 'symfony/no_php4_constructor', 'symfony/no_homoglyph_names'];

        $fixed = (new MagoWorkspace())->fix($sources, '8.3', $rules);

        self::assertSame(
            [
                'renamed' => "<?php\n\nclass Foo\n{\n    public function __construct(\$a)\n    {\n        \$this->a = \$a;\n    }\n}\n",
                'replaced' => "<?php\n\nclass Bar\n{\n\n    public function __construct(\$a)\n    {\n        \$this->a = \$a;\n    }\n}\n",
                'lookalike' => "<?php\n\nnamespace App;\n\nclass Baz\n{\n    public function __construct()\n    {\n    }\n}\n",
                'namespaced' => str_replace('function Qux()', 'function Qux(): void', $sources['namespaced']),
            ],
            $fixed,
        );
    }

    public function testRemovedDeclarationsStayRemovedAfterFormatting(): void
    {
        $sources = [
            'alone' => "<?php\n\ndeclare(strict_types=1);\n\nnamespace App;\n\nclass A\n{\n}\n",
            'ticks' => "<?php\n\ndeclare(strict_types = 1, ticks=1);\n\necho 1;\n",
            'encoding' => "<?php\n\ndeclare(encoding='UTF-8', strict_types=0);\n\necho 1;\n",
            'docblock' => "<?php\n\ndeclare(strict_types=1);\n\n/**\n * Text.\n */\nfunction f()\n{\n}\n",
            'template' => "<?php declare(strict_types=1); ?>\n<p></p>\n",
        ];
        $workspace = new MagoWorkspace();
        $rules = ['symfony/declare_strict_types'];
        $formatted = $workspace->format($workspace->fix($sources, '8.3', $rules), '8.3');

        self::assertSame(
            [
                'alone' => "<?php\n\nnamespace App;\n\nclass A\n{\n}\n",
                'ticks' => "<?php\n\ndeclare(ticks=1);\n\necho 1;\n",
                'encoding' => "<?php\n\ndeclare(encoding='UTF-8');\n\necho 1;\n",
                'docblock' => "<?php\n\n/**\n * Text.\n */\nfunction f()\n{\n}\n",
                'template' => $sources['template'],
            ],
            $formatted,
        );
        self::assertSame(['alone' => 0, 'ticks' => 0, 'encoding' => 0, 'docblock' => 0, 'template' => 0], $workspace->report($formatted, '8.3', $rules));
    }

    public function testThePresetLeavesStrictTypesAlone(): void
    {
        $source = "<?php\n\ndeclare(strict_types=1);\n\nfunction f()\n{\n}\n";
        $codes = (new MagoWorkspace())->issues(['Case' => $source], '8.3');

        self::assertContains('symfony/void_return', $codes);
        self::assertNotContains('symfony/declare_strict_types', $codes);
    }
}
