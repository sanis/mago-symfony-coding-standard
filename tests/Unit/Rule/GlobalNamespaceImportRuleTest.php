<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

final class GlobalNamespaceImportRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'global_namespace_import';
    }

    #[RequiresPhp('>= 8.4.0')]
    public function testQualifiesTheTypeOfASetHook(): void
    {
        $this->assertFixes(
            "<?php\nnamespace N;\nuse DateTime;\nclass B { public \$p { set(\\DateTime|string \$v) { } } }\n",
            "<?php\nnamespace N;\nuse DateTime;\nclass B { public \$p { set(DateTime|string \$v) { } } }\n",
        );
    }

    /** PHP-CS-Fixer leaves this one, and then removes the import. */
    public function testQualifiesTheTypeOfAByReferenceParameter(): void
    {
        $this->assertFixes(
            "<?php\nnamespace N;\nuse DateTime;\nfunction f(\\DateTime &...\$a) {}\n",
            "<?php\nnamespace N;\nuse DateTime;\nfunction f(DateTime &...\$a) {}\n",
        );
    }

    /** PHP-CS-Fixer writes a backslash before such a name, which does not parse. */
    public function testLeavesTheNameOfAMemberBeforeADoubleColon(): void
    {
        $this->assertAccepts("<?php\nnamespace N;\nuse Exception;\necho \$this->exception::class, \$a?->exception::B, A::exception::B;\n");
    }

    public function testLeavesTheNameOfAConstantInADocblockType(): void
    {
        $this->assertAccepts("<?php\nnamespace N;\nuse Exception;\n/** @var self::Exception \$x */\n");
    }

    /** PHP-CS-Fixer writes a backslash before every word that reads like the class. */
    #[DataProvider('docblockTypes')]
    public function testQualifiesOnlyTheClassNamesOfADocblock(string $expected, string $input): void
    {
        $file = "<?php\nnamespace N;\nuse Exception;\n/** %s */\n";

        $this->assertFixes(sprintf($file, $expected), sprintf($file, $input));
    }

    /** @return iterable<string, array{string, string}> the expected docblock tag and the tag */
    public static function docblockTypes(): iterable
    {
        yield 'the name of a parameter' => [
            '@param callable(\Exception $exception): void $x',
            '@param callable(Exception $exception): void $x',
        ];
        yield 'the variable of a condition' => [
            '@return ($exception is \Exception ? int : string)',
            '@return ($exception is Exception ? int : string)',
        ];
        yield 'a class before the `:` of a condition' => [
            '@return ($x is A ? \Exception : int)',
            '@return ($x is A ? Exception : int)',
        ];
        yield 'an optional array key' => [
            '@var array{exception?: \Exception} $x',
            '@var array{exception?: Exception} $x',
        ];
        yield 'an optional object key' => [
            '@var object{exception?: \Exception} $x',
            '@var object{exception?: Exception} $x',
        ];
        yield 'a key with a hyphen' => [
            '@var array{exception-code: \Exception} $x',
            '@var array{exception-code: Exception} $x',
        ];
        yield 'strings' => [
            '@var \'exception\'|"an exception"|array{\'the exception\': \Exception} $x',
            '@var \'exception\'|"an exception"|array{\'the exception\': Exception} $x',
        ];
    }

    #[DataProvider('listsOfImports')]
    public function testLeavesTheNamesOfAnImportStatement(string $code): void
    {
        $this->assertAccepts($code);
    }

    /** @return iterable<string, array{string}> */
    public static function listsOfImports(): iterable
    {
        yield 'a list of constants' => ["<?php\nnamespace N;\nuse const E_ALL, E_STRICT;\n"];
        yield 'a group of kinds' => ["<?php\nnamespace N;\nuse const Y;\nuse M\\{function x, Y};\n"];
    }

    public function testLeavesTheNameOfAnArgument(): void
    {
        $this->assertAccepts("<?php\nnamespace N;\nuse const E_ALL;\nfoo(E_ALL: 1);\n");
    }
}
