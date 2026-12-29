<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\PhpCsFixerOracle;
use Sanis\MagoSymfony\Tests\Compatibility\SymfonyRuleSet;

final class HeaderCommentRuleTest extends TestCase
{
    /** @return iterable<string, array{array<string, string>, string, 2?: non-empty-string}> */
    public static function options(): iterable
    {
        foreach (['both', 'top', 'bottom', 'none'] as $separate) {
            yield $separate => [['separate' => $separate], "<?php\ndeclare(strict_types=1);\n\n\nnamespace App;"];
        }

        yield 'a docblock on a function' => [['comment_type' => 'PHPDoc'], "<?php\n/** Returns a number. */\nfunction f() {}"];
        yield 'a different comment on the other side stays' => [['location' => 'after_open'], "<?php\ndeclare(strict_types=1);\n/* Keep this. */\nnamespace App;"];
        yield 'move before declare' => [['header' => 'Example', 'location' => 'after_open'], "<?php\n\ndeclare(strict_types=1);\n\n/*\n * Example\n */\n\nnamespace App;"];
        yield 'move a validated header with extra lines' => [
            ['validator' => '/^This file is part of the package\.(?P<EXTRA>.*)??\n\nSee LICENSE for details\.$/s'],
            "<?php\n\n/*\n * This file is part of the package.\n *\n * © Contributors\n *\n * See LICENSE for details.\n */\n\ndeclare(strict_types=1);\n\nnamespace App;",
        ];
        yield 'a validator that does not match' => [['validator' => '/^Example$/'], "<?php\n/*\n * Old\n */\necho 1;"];
        yield 'move a Unicode header before declare' => [
            ['validator' => '/^Copyright . 2026$/', 'location' => 'after_open'],
            "<?php\n\ndeclare(strict_types=1);\n\n/*\n * Copyright © 2026\n */\n\necho 1;",
        ];
        yield 'an attached Unicode header' => [
            ['validator' => '/^Copyright \x{1F4DA} 2026$/'],
            "<?php\n/**\n * Copyright 📚 2026\n */\nclass Book {}",
        ];
        yield 'carriage returns in the validator subject' => [
            ['validator' => '/^Copyright . 2026\r$/'],
            "<?php\r\n\r\n/*\r\n * Copyright © 2026\r\n */\r\n\r\necho 1;",
            "\r\n",
        ];
        yield 'one line with trailing spaces' => [['header' => 'One line.  '], '<?php echo 1;'];
        yield 'a CRLF file' => [['header' => "One\n\nTwo"], "<?php\r\ndeclare(strict_types=1);\r\n\r\nnamespace App;", "\r\n"];
        yield 'CRLF inside a string' => [[], "<?php\necho 'one\r\ntwo';\n"];
        yield 'LF inside a string' => [[], "<?php echo 'one\ntwo';\r\n", "\r\n"];
    }

    /**
     * @param array<string, string> $options
     * @param non-empty-string      $lineEnding
     */
    #[DataProvider('options')]
    public function testMatchesTheFixer(array $options, string $input, string $lineEnding = "\n"): void
    {
        $options += ['header' => SymfonyRuleSet::HEADER];
        $environment = [];
        foreach ($options as $name => $value) {
            $environment['SYMFONY_CS_HEADER_COMMENT_'.strtoupper($name)] = $value;
        }

        $mago = new MagoWorkspace(environment: $environment);
        $oracle = new PhpCsFixerOracle(SymfonyRuleSet::header());
        $expected = $oracle->fix('header_comment', $input, options: $options, lineEnding: $lineEnding);
        self::assertSame([$expected], $mago->fix([$input], '8.3', ['symfony/header_comment'], safety: []));
        self::assertSame([0], $mago->report([$expected], '8.3', ['symfony/header_comment']));
    }

    public function testAValidatorExecutionErrorIsReported(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionCode(PREG_BACKTRACK_LIMIT_ERROR);
        Preg::matchOrFail('/(*NO_JIT)(*LIMIT_MATCH=1)^(a+)+$/', 'aaaaab');
    }

    public function testAValidatorCanFallBackToBytesEvenWithAUnicodeModifier(): void
    {
        self::assertTrue(Preg::matchOrFail('/^Copyright . 2026$/u', "Copyright \xa9 2026"));
    }

    #[TestWith(['***', 'comment', 'no_empty_comment'])]
    #[TestWith(["Copyright\u{a0}2026", 'comment', 'non_printable_character'])]
    #[TestWith(['@see \Acme\License', 'PHPDoc', 'fully_qualified_strict_types'])]
    public function testOtherRulesLeaveTheActiveHeaderAlone(string $text, string $type, string $rule): void
    {
        $mago = new MagoWorkspace(environment: [
            'SYMFONY_CS_HEADER_COMMENT_HEADER' => $text,
            'SYMFONY_CS_HEADER_COMMENT_COMMENT_TYPE' => $type,
        ]);
        $open = 'PHPDoc' === $type ? '/**' : '/*';
        $source = ["<?php\n\n$open\n * $text\n */\n\nclass Foo {}"];
        $rules = ['symfony/header_comment', 'symfony/'.$rule];

        self::assertSame([1], $mago->report($source, '8.3', ['symfony/'.$rule]));
        self::assertSame([0], $mago->report($source, '8.3', $rules));
        self::assertSame($source, $mago->fix($source, '8.3', $rules));
    }

    #[TestWith(["\n", '', 'both'])]
    #[TestWith(["\n", '    ', 'both'])]
    #[TestWith(["\r\n", "\t", 'top'])]
    public function testEmptyDocblockRemovalKeepsTheHeaderSpacing(string $newline, string $indent, string $separate): void
    {
        $mago = new MagoWorkspace(environment: [
            'SYMFONY_CS_HEADER_COMMENT_HEADER' => 'Acme',
            'SYMFONY_CS_HEADER_COMMENT_SEPARATE' => $separate,
        ]);
        $header = str_replace("\n", $newline, "<?php\n\n/*\n * Acme\n */\n").('both' === $separate ? $newline : '');
        $rules = ['symfony/header_comment', 'symfony/no_empty_phpdoc'];
        self::assertSame([$header.'class Foo {}'], $mago->fix([$header.$indent.'/** */'.$newline.'class Foo {}'], '8.3', $rules));
    }

    public function testAnIndentedDeclarationKeepsTheBlankLineAfterTheHeader(): void
    {
        $mago = new MagoWorkspace(environment: [
            'SYMFONY_CS_HEADER_COMMENT_HEADER' => 'Acme',
            'SYMFONY_CS_HEADER_COMMENT_COMMENT_TYPE' => 'PHPDoc',
        ]);
        $source = ["<?php\n\ndeclare(strict_types=1);\n\n/**\n * Acme\n */\n\n    class Foo {}"];
        $rules = ['symfony/header_comment', 'symfony/no_blank_lines_after_phpdoc'];
        self::assertSame([0], $mago->report($source, '8.3', $rules));
    }

    public function testOnlyPhpAloneOrWithAShebangGetsBothFixes(): void
    {
        $mago = new MagoWorkspace(environment: ['SYMFONY_CS_HEADER_COMMENT_HEADER' => 'Acme']);
        $rules = ['symfony/header_comment', 'symfony/declare_strict_types'];
        $php = "<?php\ndeclare(strict_types=1);\necho 1;";
        $sources = [$php, "#!/usr/bin/php\n".$php, 'html'.$php, $php.' ?>html', $php.' ?><?php echo 2;', $php.' ?><?= 2 ?>'];
        self::assertSame([2, 2, 0, 0, 0, 0], $mago->report($sources, '8.3', $rules));
    }
}
