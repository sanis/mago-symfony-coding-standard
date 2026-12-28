<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/** The rules that remove docblocks and comments, run together. */
final class DocblockRemovalRulesTest extends TestCase
{
    private const RULES = [
        'symfony/no_empty_comment',
        'symfony/no_empty_phpdoc',
        'symfony/phpdoc_no_access',
        'symfony/phpdoc_no_package',
    ];

    private const EMPTY = '/** */';
    private const PACKAGE = '/** @package x */';
    private const ACCESS = '/** @access public */';
    private const REAL = '/** real */';
    private const PLAIN = '/**/';

    /** Each rule alone would leave the other docblock in place, together they would not. */
    public function testLeavesDocblocksThatKeepTokensApartAcrossRules(): void
    {
        $sources = self::programs();

        $mago = new MagoWorkspace();
        self::assertSame($sources, $mago->fix($sources, '8.3', self::RULES, safety: []));
        self::assertSame(array_fill_keys(array_keys($sources), 0), $mago->report($sources, '8.3', self::RULES));
    }

    /**
     * Every rule of the preset but `phpdoc_to_comment`, which makes these
     * docblocks comments first, and without the formatter, which would space
     * the tokens apart.
     */
    public function testFixesBesideTheOtherRulesKeepWhatTheCodeDoes(): void
    {
        $sources = self::programs();
        $mago = new MagoWorkspace();

        $fixed = $mago->inDirectory(
            $sources,
            '8.3',
            static function (string $directory) use ($mago): void {
                // Fixes that overlap wait for the next pass.
                for ($pass = 0; $pass < 3; ++$pass) {
                    $mago->mago($directory, ['lint', '--fix', '--potentially-unsafe']);
                }
            },
            "\n[linter.rules.\"symfony/phpdoc_to_comment\"]\nenabled = false\n",
        );

        foreach ($fixed as $name => $code) {
            self::assertSame(self::execute($sources[$name]), self::execute($code), $name);
        }
    }

    public function testKeepsTheTokensWhateverCommentsStandTogether(): void
    {
        $kinds = [self::EMPTY, self::PACKAGE, self::ACCESS, self::REAL, self::PLAIN];
        $pairs = [];
        foreach ($kinds as $first) {
            foreach ($kinds as $second) {
                $pairs[] = [$first, $second];
            }
        }

        $combinations = $pairs;
        foreach ($pairs as $pair) {
            foreach ($kinds as $third) {
                $combinations[] = [...$pair, $third];
            }
        }

        $sources = [];
        $shapes = ['operators' => '$a-%s-%s-$b;', 'cast' => '(%sINT%s) + 1;', 'word' => 'return%sA%s;', 'variable' => 'echo "${%sa%s}";'];
        foreach ($shapes as $shape => $code) {
            foreach ($combinations as $number => $comments) {
                for ($split = 0; $split <= count($comments); ++$split) {
                    $sources["$shape-$number-$split"] =
                        "<?php\n"
                        .sprintf(
                            $code,
                            implode('', array_slice($comments, 0, $split)),
                            implode('', array_slice($comments, $split)),
                        )
                        ."\n";
                }
            }
        }

        $fixed = (new MagoWorkspace())->fix($sources, '8.3', self::RULES, safety: []);

        self::assertNotSame($sources, $fixed);
        self::assertSame(array_map(self::tokens(...), $sources), array_map(self::tokens(...), $fixed));
    }

    #[DataProvider('separated')]
    public function testRemovesDocblocksWithWhitespaceBeside(string $expected, string $code): void
    {
        $fixed = (new MagoWorkspace())->fix(['Case' => $code], '8.3', self::RULES, safety: [])['Case'];

        self::assertSame($expected, $fixed);
    }

    /** @return iterable<string, array{string, string}> the expected code and the code */
    public static function separated(): iterable
    {
        yield 'spaces' => ["<?php\nreturn   A;\n", "<?php\nreturn ".self::PACKAGE.' '.self::ACCESS." A;\n"];
        // As where one rule removes both, the line of the second one stays.
        yield 'lines' => ["<?php\nfoo();\n\nbar();\n", "<?php\nfoo();\n".self::PACKAGE."\n".self::EMPTY."\nbar();\n"];
        $operators = "<?php\n\$a-".self::REAL."-\$b;\n";
        yield 'far from operators a docblock keeps apart' => [$operators."\nfoo();\n", $operators.self::PACKAGE."\nfoo();\n"];
    }

    /** `is_null` removes the `!` that the docblock would otherwise stand against. */
    #[DataProvider('annotations')]
    public function testKeepsWordsApartBesideAnotherFix(string $docblock): void
    {
        $code = "<?php\nreturn".$docblock."!is_null(\$a);\n";
        $rules = [...self::RULES, 'symfony/is_null'];

        $fixed = (new MagoWorkspace())->fix(['Case' => $code], '8.3', $rules, safety: ['--potentially-unsafe'])['Case'];

        self::assertSame("<?php\nreturn null !== \$a;\n", $fixed);
    }

    /** @return iterable<string, array{string}> */
    public static function annotations(): iterable
    {
        yield 'package' => [self::PACKAGE];
        yield 'access' => [self::ACCESS];
        yield 'two of them' => [self::PACKAGE.self::PACKAGE];
    }

    /** @return array<string, string> docblocks without whitespace between them */
    private static function together(): array
    {
        return [
            'package-access' => self::PACKAGE.self::ACCESS,
            'access-package' => self::ACCESS.self::PACKAGE,
            'empty-package' => self::EMPTY.self::PACKAGE,
            'package-empty' => self::PACKAGE.self::EMPTY,
            'empty-access' => self::EMPTY.self::ACCESS,
            'access-empty' => self::ACCESS.self::EMPTY,
            'package-empty-access' => self::PACKAGE.self::EMPTY.self::ACCESS,
        ];
    }

    /** @return array<string, array{string, string}> docblocks with a token between them */
    private static function apart(): array
    {
        return [
            'package-access' => [self::PACKAGE, self::ACCESS],
            'access-package' => [self::ACCESS, self::PACKAGE],
            'empty-package' => [self::EMPTY, self::PACKAGE],
            'package-empty' => [self::PACKAGE, self::EMPTY],
            'real-package' => [self::REAL, self::PACKAGE],
            'package-real' => [self::PACKAGE, self::REAL],
            'real-package-access' => [self::REAL, self::PACKAGE.self::ACCESS],
        ];
    }

    /**
     * Programs that print something else, or do not run, without the docblocks.
     *
     * @return array<string, string>
     */
    private static function programs(): array
    {
        $programs = [];
        foreach (self::together() as $name => $between) {
            $programs["cast-after-$name"] = "<?php\ndefine('INT', 41);\necho (INT".$between.") + 1;\n";
            $programs["cast-before-$name"] = "<?php\ndefine('INT', 41);\necho (".$between."INT) + 1;\n";
            $programs["word-$name"] = "<?php\ndefine('A', 'a');\necho (static function () {\n    return".$between."A;\n})();\n";
        }

        foreach (self::apart() as $name => [$first, $second]) {
            $programs["cast-around-$name"] = "<?php\ndefine('INT', 41);\necho (".$first.'INT'.$second.") + 1;\n";
            foreach (['minus' => '-'.$first.'-'.$second.'-', 'plus' => '+'.$first.'+'.$second.'+', 'decrement' => '-'.$first.'-'.$second.'--'] as $operator => $between) {
                $programs["$operator-$name"] = "<?php\n\$a = 5;\n\$b = 2;\necho \$a".$between."\$b, ' ', \$b;\n";
            }
        }

        return $programs;
    }

    /** @return list<array{int, string}> the tokens that are no whitespace and no comment */
    private static function tokens(string $code): array
    {
        $tokens = [];
        foreach (\PhpToken::tokenize($code) as $token) {
            if (!$token->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])) {
                $tokens[] = [$token->id, $token->text];
            }
        }

        return $tokens;
    }

    private static function execute(string $code): string
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'mago-symfony-');
        file_put_contents($file, $code);
        $output = (string) shell_exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($file).' 2>&1');
        unlink($file);

        return $output;
    }
}
