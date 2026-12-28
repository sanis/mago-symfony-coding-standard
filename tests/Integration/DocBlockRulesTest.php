<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\CaseSet;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\PhpCsFixerOracle;
use Sanis\MagoSymfony\Tests\Compatibility\SymfonyRuleSet;

/** The extension rules working together, on real code, and next to the formatter. */
#[RequiresPhp('>= 8.5.0')]
final class DocBlockRulesTest extends TestCase
{
    /** In the order of PHP-CS-Fixer's priorities. */
    private const FIXERS = ['no_superfluous_phpdoc_tags', 'phpdoc_order', 'phpdoc_separation'];

    /** Every PHP file of the development dependencies, a few thousand in all. */
    public function testTheyWriteExactlyWhatPhpCsFixerWritesOnRealCode(): void
    {
        $vendor = dirname(__DIR__, 2).'/vendor/';
        $sources = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($vendor, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            // Mago's own package is left out, as its content follows the installed version,
            // and fixtures, among which are files built to be pathologically large.
            if ('php' !== $file->getExtension() || 1 === preg_match('~/(carthage-software|Fixtures)/~', $file->getPathname())) {
                continue;
            }

            $source = (string) file_get_contents($file->getPathname());
            try {
                \PhpToken::tokenize($source, TOKEN_PARSE);
            } catch (\CompileError) {
                continue;
            }

            $sources['file-'.count($sources)] = $source;
        }

        $oracle = new PhpCsFixerOracle(new SymfonyRuleSet());
        $expected = [];
        foreach ($sources as $name => $source) {
            foreach (self::FIXERS as $fixer) {
                $source = $oracle->fix($fixer, $source);
            }

            $expected[$name] = $source;
        }

        self::assertGreaterThan(150, count(array_diff_assoc($expected, $sources)), 'The corpus no longer exercises the rules.');

        $fixed = (new MagoWorkspace())->fix($sources, '8.5', self::rules(), safety: []);

        self::assertSame([], array_keys(array_diff_assoc($fixed, $expected)));
    }

    /** Code the upstream cases do not cover: DNF types, keywords as names, braces in strings, imports of every shape, and non-ASCII bytes. */
    public function testTheyReadScopeTypesAndTextAsPhpCsFixerDoes(): void
    {
        $sources = [];
        foreach ([
            'dnf-first' => ['(Countable&Traversable)|Other', 'Countable&Traversable'],
            'dnf-both' => ['(A&B)|(C&D)', 'C&D'],
            'dnf-null' => ['(A&B)|null', 'A&B'],
            'dnf-last-plain' => ['C|(A&B)', 'C'],
            'dnf-last-group' => ['C|(A&B)', 'A&B'],
        ] as $name => [$native, $documented]) {
            $sources[$name] = "<?php\n\n/**\n * @param $documented \$x\n * @param int \$y\n */\nfunction f($native \$x, int \$y) {}\n";
        }

        foreach ([
            'namespace-constant' => "private const NAMESPACE = 'x';",
            'namespace-fetch' => 'public $x = self::NAMESPACE;',
            'namespace-method' => 'public function namespace() {}',
            'class-like-methods' => 'public function class() {} public function interface() {} public function trait() {}',
            'closing-brace-in-string' => 'public function a($i) { return "$i}"; }',
            'opening-brace-in-string' => 'public function a($i) { return "$i{"; }',
            'trait-use-after-string' => 'public function a($i) { return "$i}"; } use Shared\\Foo;',
        ] as $name => $member) {
            $sources[$name] = <<<PHP
                <?php

                namespace App;

                class Box
                {
                    $member

                    /**
                     * @param \\Bar \$other
                     * @param \\App\\Foo \$same
                     * @return Box
                     */
                    public function b(Bar \$other, Foo \$same): self {}
                }

                PHP;
        }

        foreach ([
            'function-group' => 'use function X\\{note, text};',
            'function-in-mixed-group' => 'use X\\{Text, function note};',
            'const-in-mixed-group' => 'use X\\{Text, const Note};',
            'const-group' => 'use const X\\{Note, Text};',
            'function-list' => 'use function X\\note, X\\text;',
            'const-list' => 'use const X\\Note, X\\Text;',
            'single-function' => 'use function X\\note;',
        ] as $name => $import) {
            $sources["$name-after-class-import"] = "<?php\n\nuse App\\Model\\Note;\n$import\n\n/** @param \\App\\Model\\Note \$n */\nfunction f(Note \$n) {}\n";
            $sources["$name-in-namespace"] = "<?php\n\nnamespace App;\n\n$import\n\n/** @param \\X\\Note \$n */\nfunction f(Note \$n) {}\n";
        }

        foreach ([
            'closure' => 'function () { return 1; }',
            'match' => 'match (true) { default => 1 }',
        ] as $name => $argument) {
            foreach (['imported' => ['\\Q\\Shared', '\\Q\\Shared'], 'relative' => ['Shared', '\\N\\Shared']] as $form => [$trait, $documented]) {
                $sources["anonymous-class-$name-$form"] = "<?php\n\nnamespace N;\n\n\$x = new class($argument) {\n    use $trait;\n};\n\n/** @param $documented \$b */\nfunction f(Shared \$b) {}\n";
            }
        }

        foreach ([
            'leading-backslash' => ['use \\Q\\Shared;', '\\Q\\Shared', 'Shared'],
            'leading-backslash-alias' => ['use \\Q\\Shared as Baz;', '\\Q\\Shared', 'Baz'],
            'closing-tag' => ["use A\\Foo ?>\n<?php", '\\A\\Foo', 'Foo'],
            'closing-tag-alias' => ["use A\\Foo as Baz ?>\n<?php", '\\A\\Foo', 'Baz'],
            'closing-tag-function' => ["use A\\Note;\nuse function B\\note ?>\n<?php", '\\A\\Note', 'Note'],
        ] as $name => [$import, $documented, $native]) {
            $sources[$name] = "<?php\n\n$import\n\n/** @param $documented \$a */\nfunction f($native \$a) {}\n";
        }

        $sources['no-break-space-line'] = "<?php\n\n/**\n * @param int \$a\n * \u{A0}\n * @return int\n */\nfunction f(\$a) {}\n";
        $sources['invalid-utf-8'] = "<?php\n\n/**\n * Caf\xE9.\n * @return int\n * @param int \$a\n */\nfunction f(int \$a) {}\n";

        $oracle = new PhpCsFixerOracle(new SymfonyRuleSet());
        $expected = [];
        foreach ($sources as $name => $source) {
            foreach (self::FIXERS as $fixer) {
                $source = $oracle->fix($fixer, $source);
            }

            $expected[$name] = $source;
        }

        self::assertSame($expected, (new MagoWorkspace())->fix($sources, '8.5', self::rules(), safety: []));
    }

    /** Rules must not fight the formatter: formatting after fixing changes nothing more. */
    /** No case of PHP-CS-Fixer's covers these tags: the expected code is what 3.95.33 writes. */
    public function testTheVarTagsOfStaticAnalysersDeclareTypes(): void
    {
        $workspace = new MagoWorkspace();
        $sources = ['Case' => "<?php\n\nnamespace App;\n\n/** @phpstan-var integer|NULL \$a */\n\$a = null;\n\n/** @psalm-var NULL|\\DateTime \$b */\n\$b = null;\n"];

        self::assertSame(
            ['Case' => "<?php\n\nnamespace App;\n\n/** @phpstan-var int|null \$a */\n\$a = null;\n\n/** @psalm-var \\DateTime|null \$b */\n\$b = null;\n"],
            $workspace->fix($sources, '8.3', ['symfony/phpdoc_types', 'symfony/phpdoc_scalar', 'symfony/phpdoc_types_order']),
        );

        $imported = ['Case' => "<?php\n\nnamespace App;\n\nuse DateTime;\n\n/** @phpstan-var DateTime \$a */\n\$a = new DateTime();\n\n/** @psalm-var DateTime \$b */\n\$b = \$a;\n"];

        self::assertSame(
            ['Case' => "<?php\n\nnamespace App;\n\nuse DateTime;\n\n/** @phpstan-var \\DateTime \$a */\n\$a = new \\DateTime();\n\n/** @psalm-var \\DateTime \$b */\n\$b = \$a;\n"],
            $workspace->fix($imported, '8.3', ['symfony/global_namespace_import']),
        );
    }

    public function testFormattingAfterFixingIsStable(): void
    {
        $cases = new CaseSet();
        $sources = [];
        foreach (self::FIXERS as $fixer) {
            foreach (array_values($cases->cases($fixer)) as $i => $case) {
                $sources["$fixer-$i"] = $case->input;
            }
        }

        $mago = new MagoWorkspace();
        $fixed = $mago->fix($mago->format($sources, '8.5'), '8.5', self::rules());

        self::assertSame($fixed, $mago->format($fixed, '8.5'), 'The formatter changes fixed code again.');
        self::assertSame($fixed, $mago->fix($fixed, '8.5', self::rules()), 'The rules change fixed code again.');
    }

    /** @return list<string> */
    private static function rules(): array
    {
        return array_map(static fn (string $fixer): string => 'symfony/'.$fixer, self::FIXERS);
    }
}
