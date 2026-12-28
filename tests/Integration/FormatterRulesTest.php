<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

final class FormatterRulesTest extends TestCase
{
    public function testSafeFixesBeforeFormatting(): void
    {
        $sources = [
            'keywords' => '<?php CLASS X { PUBLIC FUNCTION MaTcH() { RETURN True AND NULL; } } ECHO X::ClASs, X::MaTcH(), NAMESPACE\Foo;',
            'halt' => '<?php __HALT_COMPILER(); ECHO X::ClASs; ?>',
            'array' => '<?php $a = [ /* c */ 1 ]; echo $a[ 0 ];',
            'anonymous' => '<?php new class()extends A {}; new class(/* c */) {}; new class(1) {}; new A;',
            'namespace' => "<?php\n/* license */\nnamespace A;",
            'method' => "<?php class X {\n    /** Doc */ public function f() {}\n\n    // g\n\n    function g() {}\n}",
            'function' => "<?php\n/* free */ function f() {}",
            'mixed' => '<?php echo 1 ?> text',
            'match' => '<?php echo match (1) { default => 1 } ?>',
        ];
        $rules = ['symfony/lowercase_keywords', 'symfony/trim_array_spaces', 'symfony/new_with_parentheses', 'symfony/blank_lines_before_namespace', 'symfony/class_attributes_separation', 'symfony/no_closing_tag'];
        $fixed = (new MagoWorkspace())->fix($sources, '8.3', $rules, []);
        self::assertSame('<?php class X { public function MaTcH() { return True and NULL; } } echo X::class, X::MaTcH(), namespace\Foo;', $fixed['keywords']);
        self::assertSame('<?php $a = [/* c */ 1]; echo $a[ 0 ];', $fixed['array']);
        self::assertSame('<?php new class extends A {}; new class(/* c */) {}; new class(1) {}; new A;', $fixed['anonymous']);
        self::assertSame("<?php\n/* license */\n\nnamespace A;", $fixed['namespace']);
        self::assertSame("<?php class X {\n    /** Doc */\n    public function f() {}\n\n    // g\n    function g() {}\n}", $fixed['method']);
        self::assertSame('<?php echo match (1) { default => 1 };', $fixed['match']);
        foreach (['function', 'mixed', 'halt'] as $key) {
            self::assertSame($sources[$key], $fixed[$key]);
        }
    }

    public function testSemicolonGoesBeforeTheLineComment(): void
    {
        $sources = [];
        foreach (MagoBehaviourTest::lineCommentsBeforeTheFinalClosingTag() as [, $source]) {
            $sources[] = $source;
        }

        $fixed = (new MagoWorkspace())->fix($sources, '8.3', ['symfony/no_closing_tag'], []);
        foreach ($fixed as $code) {
            self::assertMatchesRegularExpression('~;\s*(?://|#) c\s*$~', $code);
            \PhpToken::tokenize($code, TOKEN_PARSE);
        }
    }
}
