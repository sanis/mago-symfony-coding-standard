<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/** The string, comment and file rules, where upstream's cases do not pin them. */
#[RequiresPhp('>= 8.5.0')]
final class StringAndFileRulesTest extends TestCase
{
    private const FIXERS = [
        'backtick_to_shell_exec',
        'echo_tag_syntax',
        'encoding',
        'full_opening_tag',
        'no_mixed_echo_print',
        'non_printable_character',
        'simple_to_complex_string_variable',
        'single_line_comment_spacing',
        'single_line_comment_style',
        'single_quote',
        'string_line_ending',
    ];

    public function testTheirFixesAddUp(): void
    {
        $source = "\u{feff}<?\n\n#a\n/*b*/\nif (\$c) {\n    print \"d\";\n}\necho`e`;\n\$f = \"\${g}\r\n\";\n";
        $expected = "<?php\n\n// a\n/* b */\nif (\$c) {\n    echo 'd';\n}\necho shell_exec('e');\n\$f = \"{\$g}\n\";\n";

        self::assertSame($expected, $this->fix($source));
    }

    public function testAPlainFixLeavesTheRiskyRules(): void
    {
        $source = "<?php\n\$a = \"b\u{a0}\r\nc\";\n";

        $risky = ['symfony/non_printable_character', 'symfony/string_line_ending'];

        self::assertSame($source, (new MagoWorkspace())->fix(['a' => $source], '8.3', $risky, [])['a']);
    }

    public function testTheyKeepWhatTheCodeDoes(): void
    {
        $source = implode("\n", [
            '<?php',
            '',
            'for (; ; print 1) {',
            '}',
            'print $a or exit;',
            '$b = "\\\\$${c}";',
            '$d = \'e\\\\\';',
            "\$f = 'g\\\\\u{200b}';",
            "\$h = b'\u{200b}\$i';",
            "\$j = \"k\\\u{200b}\";",
            '$l = <<<\'M\'',
            "    \\\\ {\$n} \u{200b}",
            '    M;',
            "\$o = \"\x0C\u{2028}\";",
            "#?\u{200b}>",
            '',
        ]);
        $expected = implode("\n", [
            '<?php',
            '',
            'for (; ; print 1) {',
            '}',
            'print $a or exit;',
            '$b = "\\\\\${$c}";',
            '$d = \'e\\\\\';',
            '$f = "g\\\\\u{200b}";',
            '$h = b"\u{200b}\$i";',
            '$j = "k\\\\\u{200b}";',
            '$l = <<<M',
            '    \\\\\\\\ {\$n} \u{200b}',
            '    M;',
            "\$o = '\x0C\u{2028}';",
            "// ?\u{200b}>",
            '',
        ]);

        self::assertSame($expected, $this->fix($source));
    }

    public function testADollarAtTheEndOfALineStaysOne(): void
    {
        $source = "<?php\n\n\$a = \"cost \$\n\${b}\";\n\$c = <<<E\n    cost \$\n    \${b}\n    E;\n";
        $expected = "<?php\n\n\$a = \"cost \$\n{\$b}\";\n\$c = <<<E\n    cost \$\n    {\$b}\n    E;\n";

        self::assertSame($expected, $this->fix($source));
    }

    public function testQuotesAreSingledBeforeStringsAreJoined(): void
    {
        $source = "<?php\n\necho \"foo\".\"\\n\";\necho \"a\".\"b\";\n";
        $expected = "<?php\n\necho 'foo'.\"\\n\";\necho 'ab';\n";

        $rules = ['symfony/no_useless_concat_operator', 'symfony/single_quote'];

        self::assertSame($expected, (new MagoWorkspace())->fix(['a' => $source], '8.3', $rules)['a']);
    }

    public function testAUnicodeSpaceAlreadySetsACommentApart(): void
    {
        $source = "<?php\n\n//\u{3000}a\n//\u{a0}b\n#\u{3000}c\n/*\u{a0}d */\n";

        $rules = ['symfony/single_line_comment_spacing'];

        self::assertSame($source, (new MagoWorkspace())->fix(['a' => $source], '8.3', $rules)['a']);
    }

    public function testAShortTagBeforeAUnicodeSpaceIsCompleted(): void
    {
        $rules = ['symfony/full_opening_tag'];
        $fixed = (new MagoWorkspace())->fix(['a' => "<p><?\u{3000}?></p>\n"], '8.3', $rules)['a'];

        self::assertContains($fixed, ["<p><?php\u{3000}?></p>\n", "<p><?php \u{3000}?></p>\n"]);
    }

    public function testInlineHtmlDoesNotBecomeCode(): void
    {
        $tags = [
            "<\u{200b}?php",
            "<?\u{200b}php",
            "<?ph\u{200b}p",
            "<?php\u{a0}",
            "<?\u{200b}=",
            "<\u{200b}?",
            "<?\u{200b}",
            "<?\u{a0}",
        ];
        $sources = array_map(static fn (string $tag): string => "<p>{$tag} echo 1; ?></p>\n", $tags);
        $sources['text'] = "<p>a\u{a0}b\u{200b}c</p>\n";
        $sources['echo'] = "<p><\u{2060}?echo 1; ?></p>\n";
        $sources['xml'] = "<p><\u{200b}?xml?></p>\n";

        $fixed = (new MagoWorkspace())->fix($sources, '8.3', ['symfony/non_printable_character']);

        self::assertSame(array_replace($sources, ['text' => "<p>a bc</p>\n"]), $fixed);
    }

    public function testACommentThatOpensWithASlashedStarIsLeftAlone(): void
    {
        $source = "<?php\n\n/*//// a\u{a0}b ////*/\n/* c\u{a0}d */\n";
        $expected = "<?php\n\n/*//// a\u{a0}b ////*/\n/* c d */\n";

        $rules = ['symfony/non_printable_character'];

        self::assertSame($expected, (new MagoWorkspace())->fix(['a' => $source], '8.3', $rules)['a']);
    }

    public function testAHeredocThatAnEscapeWouldEndIsNotReported(): void
    {
        $sources = [
            'heredoc' => "<?php\n\n\$a = <<<NOTE\n    NOTE\u{a0}: b\n    NOTE;\n",
            'nowdoc' => "<?php\n\n\$a = <<<'NOTE'\nNOTE\u{200b}\nNOTE;\n",
            'nested' => "<?php\n\n\$a = <<<A\n{\$f(<<<B\nb\nB)}\nA\u{a0}\nA;\n",
            'after an interpolation' => "<?php\n\n\$a = <<<NOTE\n{\$b}NOTE\u{a0}: c\nNOTE;\n",
        ];

        $reported = (new MagoWorkspace())->report($sources, '8.3', ['symfony/non_printable_character']);

        self::assertSame(['heredoc' => 0, 'nowdoc' => 0, 'nested' => 0, 'after an interpolation' => 1], $reported);
    }

    public function testAHashCommentRightAfterADivisionIsNotReported(): void
    {
        $sources = [
            'joined' => "<?php\n\n\$a = 6 /# per unit\n-2;\n",
            'apart' => "<?php\n\n\$a = 6 / # per unit\n-2;\n",
        ];

        $reported = (new MagoWorkspace())->report($sources, '8.3', ['symfony/single_line_comment_style']);

        self::assertSame(['joined' => 0, 'apart' => 1], $reported);
    }

    public function testACommandThatIsOneVariableStaysAString(): void
    {
        $source = "<?php\n\n\$a = `\$b`;\n";
        $expected = "<?php\n\n\$a = shell_exec(\"\$b\");\n";

        self::assertSame($expected, $this->fix($source));
    }

    public function testBackticksStayWhereShellExecIsAnotherFunction(): void
    {
        $source = "<?php\n\nnamespace A;\n\nuse function B\\shell_exec;\n\n\$c = `d`;\n\$e = `echo \"f\"`;\n";

        self::assertSame($source, $this->fix($source));
    }

    private function fix(string $source): string
    {
        return (new MagoWorkspace())->fix(['a' => $source], '8.3', $this->rules())['a'];
    }

    /** @return list<string> */
    private function rules(): array
    {
        return array_map(static fn (string $fixer): string => 'symfony/'.$fixer, self::FIXERS);
    }
}
