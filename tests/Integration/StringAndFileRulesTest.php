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
