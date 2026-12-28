<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\RequiresPhp;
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
            'method' => "<?php class X {\n    /** Doc */ public function f() {}\n\n    // g\n\n    function g() {}\n\n    /* h */\n\n    function h() {}\n}",
            'attributes' => "<?php class X {\n    #[A]\n    /** Doc */ public static function f() {}\n\n    #[B]\n    /** Doc */\n\n    function g() {}\n}",
            'function' => "<?php\n/* free */ function f() {}",
            'mixed' => '<?php echo 1 ?> text',
            'whitespace' => '<?php echo 1; ?> ',
            'template' => "#!script\n<?= 1 ?> text <?= 2 ?>",
            'echo' => '<?= $value ?>',
            'script' => "#!/usr/bin/env php\n<?php echo 1 ?>",
            'empty' => "#!/usr/bin/env php\n<?php /* license */ ?>",
            'shortScript' => "#!/usr/bin/env php\n<?= 1 // c?>",
            'match' => '<?php echo match (1) { default => 1 } ?>',
        ];
        $rules = ['symfony/lowercase_keywords', 'symfony/trim_array_spaces', 'symfony/new_with_parentheses', 'symfony/blank_lines_before_namespace', 'symfony/class_attributes_separation', 'symfony/no_closing_tag'];
        $fixed = (new MagoWorkspace())->fix($sources, '8.3', $rules, []);
        self::assertSame('<?php class X { public function MaTcH() { return True and NULL; } } echo X::class, X::MaTcH(), namespace\Foo;', $fixed['keywords']);
        self::assertSame('<?php $a = [/* c */ 1]; echo $a[ 0 ];', $fixed['array']);
        self::assertSame('<?php new class extends A {}; new class(/* c */) {}; new class(1) {}; new A;', $fixed['anonymous']);
        self::assertSame("<?php\n/* license */\n\nnamespace A;", $fixed['namespace']);
        self::assertSame("<?php class X {\n    /** Doc */\n    public function f() {}\n\n    // g\n\n    function g() {}\n\n    /* h */\n\n    function h() {}\n}", $fixed['method']);
        self::assertSame("<?php class X {\n    #[A]\n    /** Doc */\n    public static function f() {}\n\n    #[B]\n    /** Doc */\n    function g() {}\n}", $fixed['attributes']);
        self::assertSame('<?php echo match (1) { default => 1 };', $fixed['match']);
        self::assertSame('<?= $value;', $fixed['echo']);
        self::assertSame("#!/usr/bin/env php\n<?php echo 1;", $fixed['script']);
        self::assertSame("#!/usr/bin/env php\n<?php /* license */", $fixed['empty']);
        self::assertSame("#!/usr/bin/env php\n<?= 1; // c", $fixed['shortScript']);
        foreach (['function', 'mixed', 'whitespace', 'template', 'halt'] as $key) {
            self::assertSame($sources[$key], $fixed[$key]);
        }
    }

    public function testTrailingMemberCommentsStaySeparateFromTheNextMethodAfterFormatting(): void
    {
        $sources = [
            'interface' => "<?php interface I { public function a(); /** B. */\n\n    public function b(); }",
            'abstract' => "<?php abstract class A { abstract function a(); /** B. */\n\n    function b() {} }",
            'method' => "<?php class M { function a() {} /** B. */\n\n    public function b() {} }",
            'property' => "<?php class P { public int \$a; /** B. */\n\n    function b() {} }",
            'constant' => "<?php class C { const A = 1; /** B. */\n\n    function b() {} }",
            'trait' => "<?php class T { use A; /** B. */\n\n    function b() {} }",
            'adaptation' => "<?php class U { use A { a as alias; } /** B. */\n\n    function b() {} }",
            'enum' => "<?php enum E { case A; /** B. */\n\n    function b() {} }",
        ];
        $mago = new MagoWorkspace();
        $rules = ['symfony/class_attributes_separation', 'symfony/no_blank_lines_after_phpdoc'];
        self::assertSame(array_fill_keys(array_keys($sources), 0), $mago->report($sources, '8.3', $rules));
        [, $fights] = $mago->fixAndFormat($sources, '8.3', $rules);
        self::assertSame([], $fights);
    }

    #[RequiresPhp('>= 8.4.0')]
    public function testArraySpacesIgnoreOffsetsAfterConstruction(): void
    {
        $sources = [
            'named' => '<?php echo (new ArrayObject([1]))[ 0 ];',
            'anonymous' => '<?php echo new class([1]) extends ArrayObject {}[ 0 ];',
        ];
        $mago = new MagoWorkspace();
        $rules = ['symfony/trim_array_spaces'];
        self::assertSame(['named' => 0, 'anonymous' => 0], $mago->report($sources, '8.4', $rules));
        self::assertSame($sources, $mago->fix($sources, '8.4', $rules, []));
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
