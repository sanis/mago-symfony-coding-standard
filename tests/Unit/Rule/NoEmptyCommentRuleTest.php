<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\SymfonyExtension;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/** PHP-CS-Fixer's own cases run in the compatibility harness. */
final class NoEmptyCommentRuleTest extends TestCase
{
    /** @return iterable<string, array{string}> code that reads as other tokens without the comment */
    public static function keptApart(): iterable
    {
        yield 'a keyword and a number' => ['return/**/1;'];
        yield 'a keyword and a name' => ['$a = new/**/Foo();'];
        yield 'two pluses' => ['$a = $b+/**/+$c;'];
        yield 'a number and a dot' => ['$a = 1/**/.\'a\';'];
        yield 'a name that would turn into a cast' => ['(INT/**/) + 1;'];
        yield 'the same after the parenthesis' => ['(/**/INT) + 1;'];
        yield 'a cast with a space before the name' => ['( /**/INT ) + 1;'];
        yield 'a cast with a space after the name' => ['(INT /**/) + 1;'];
        yield 'a cast that would not parse' => ['f(INT/**/);'];
        yield 'the same before the name' => ['f(/**/INT);'];
        yield 'a constant that would turn into a variable name' => ['echo "${a/**/}";'];
    }

    #[DataProvider('keptApart')]
    public function testLeavesACommentThatKeepsTokensApart(string $code): void
    {
        $mago = new MagoWorkspace();

        self::assertSame(0, $mago->report(['Case' => "<?php\n".$code."\n"], '8.3', ['symfony/no_empty_comment'])['Case']);
    }

    /** @return iterable<string, array{string, string}> the code and the fixed one */
    public static function removed(): iterable
    {
        yield 'between two tokens that stay' => ['f(/**/$a);', 'f($a);'];
        yield 'one of two that together keep words apart' => ['return/**//**/1;', 'return/**/1;'];
        yield 'before an empty docblock that may go too' => ['return/** *//**/1;', 'return/** *//**/1;'];
        yield 'after an indented heredoc' => ["\$a = <<<EOT\n  x\n  EOT/**/.'b';", "\$a = <<<EOT\n  x\n  EOT.'b';"];
        yield 'after a heredoc with a quote' => ["\$a = <<<EOT\nit's\nEOT;\nf(/**/\$a);", "\$a = <<<EOT\nit's\nEOT;\nf(\$a);"];
        yield 'after a string with a variable' => ['echo "a$b"/**/;', 'echo "a$b";'];
    }

    #[DataProvider('removed')]
    public function testRemovesWhatTheTokensDoNotNeed(string $code, string $fixed): void
    {
        $mago = new MagoWorkspace();

        self::assertSame(
            "<?php\n".$fixed."\n",
            $mago->fix(['Case' => "<?php\n".$code."\n"], '8.3', ['symfony/no_empty_comment'], safety: [])['Case'],
        );
    }

    /** @return iterable<string, array{string, string, string}> a rule that changes what follows, the code and the fixed one */
    public static function changedBeside(): iterable
    {
        yield 'a negation that goes' => ['is_null', 'return/**/!is_null($a);', 'return null !== $a;'];
        yield 'a backtick that becomes a name' => ['backtick_to_shell_exec', 'return/**/`ls`;', 'return shell_exec("ls");'];
        yield 'an operand that moves' => ['yoda_style', 'return/**/$a == 1;', 'return 1 == $a;'];
    }

    #[DataProvider('changedBeside')]
    public function testKeepsWordsApartBesideAnotherFix(string $rule, string $code, string $fixed): void
    {
        $mago = new MagoWorkspace();

        self::assertSame(
            "<?php\n".$fixed."\n",
            $mago->fix(['Case' => "<?php\n".$code."\n"], '8.3', ['symfony/no_empty_comment', 'symfony/'.$rule])['Case'],
        );
    }

    /** @return iterable<string, array{string, string}> the member and the fixed one */
    public static function typesThatAreRewritten(): iterable
    {
        yield 'a promoted property with a long name' => ['public function __construct(private/**/\Foo\Bar $a) {}', 'public function __construct(private Bar $a) {}'];
        yield 'a property with a long name' => ['public/**/\Foo\Bar $a;', 'public Bar $a;'];
        yield 'a property with a global name' => ['public/**/DateTime $a;', 'public \DateTime $a;'];
        yield 'a promoted property with a global name' => ['public function __construct(private/**/DateTime $a) {}', 'public function __construct(private \DateTime $a) {}'];
    }

    #[DataProvider('typesThatAreRewritten')]
    public function testKeepsWordsApartWhenTheTypeIsRewritten(string $member, string $fixed): void
    {
        $head = "<?php\nnamespace N;\nuse DateTime;\nuse Foo\\Bar;\nclass A { ";
        $rules = ['symfony/no_empty_comment', 'symfony/modifier_keywords', 'symfony/fully_qualified_strict_types', 'symfony/global_namespace_import'];
        $result = (new MagoWorkspace())->fix(['Case' => $head.$member." }\n"], '8.4', $rules)['Case'];

        self::assertStringEndsWith('class A { '.$fixed." }\n", $result);
    }

    public function testThePresetSettlesWithTheModifierKept(): void
    {
        $mago = new MagoWorkspace();
        $code = "<?php\nclass Foo\n{\n    public/* */static \$bar;\n}\n";
        $rules = $mago->activeRules('8.3');
        foreach (SymfonyExtension::rules() as $rule) {
            $rules[] = $rule->getDefinition()->code;
        }

        self::assertSame(
            str_replace('public/* */static', 'public static', $code),
            $mago->fix(['Case' => $code], '8.3', $rules)['Case'],
        );
    }
}
