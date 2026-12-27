<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rewrite;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Imports\Buffer;
use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rewrite\Unfixable;

/** Where the list of the import rules behaves differently from the one it extends. */
final class TokenListTest extends TestCase
{
    public function testABracketWithARoleIsNoPlainBracketExceptToTheImportRules(): void
    {
        $array = '<?php $a = [1];';
        self::assertFalse((new Code($array))->is(5, '['));
        self::assertTrue((new Buffer($array))->is(5, '['));

        $typed = new Buffer('<?php class A { public (B&C)|null $d; }');
        self::assertTrue($typed->hasRole(9, 'type'));
        self::assertTrue($typed->is(9, '('));

        $reference = '<?php $a = &$b;';
        self::assertTrue((new Code($reference))->is(5, '&'));
        self::assertFalse((new Buffer($reference))->is(5, '&'));
    }

    /** @return iterable<string, array{string}> */
    public static function unclosed(): iterable
    {
        yield 'nothing closes it' => ['<?php f('];
        yield 'another bracket is open inside' => ['<?php f([); g'];
    }

    #[DataProvider('unclosed')]
    public function testAnUnclosedBracketStopsOnlyARewrite(string $code): void
    {
        $buffer = new Buffer($code);
        self::assertSame(str_contains($code, ')') ? 4 : $buffer->count() - 1, $buffer->blockEnd(2));

        $this->expectException(Unfixable::class);
        (new Code($code))->blockEnd(2);
    }

    public function testTheImportRulesReadHalfAnAttribute(): void
    {
        $buffer = new Buffer('<?php function f(#[A(');

        self::assertSame($buffer->count() - 1, $buffer->blockEnd(5));
    }

    public function testATextSetWithoutAKindKeepsItOnlyForTheImportRules(): void
    {
        $code = new Code('<?php A;');
        $code->set(1, '{');
        self::assertTrue($code->is(1, '{'));

        $buffer = new Buffer('<?php A;');
        $buffer->set(1, '\\A');
        self::assertTrue($buffer->is(1, T_STRING));
        self::assertSame('\\A', $buffer->text(1));
    }

    public function testOnlyTheImportRulesTellTheNamespaceOfARelativeNameApart(): void
    {
        $code = '<?php namespace\\a();';

        self::assertTrue((new Code($code))->is(1, T_STRING));
        self::assertFalse((new Buffer($code))->is(1, T_STRING));
    }

    public function testAMissingTokenIsNotAnEmptyOne(): void
    {
        self::assertFalse((new Code('<?php a;'))->isEmpty(9));
        self::assertFalse((new Buffer('<?php a;'))->isEmpty(9));
    }

    public function testRemovingATokenJoinsTheWhitespaceAroundIt(): void
    {
        foreach ([new Code('<?php a ; b;'), new Buffer('<?php a ; b;')] as $list) {
            $list->clearAndMergeWhitespace(3);
            self::assertTrue($list->is(2, T_WHITESPACE));
            self::assertTrue($list->isEmpty(4));
        }

        // With no whitespace before, what follows moves into the gap.
        foreach ([new Code('<?php a; b;'), new Buffer('<?php a; b;')] as $list) {
            $list->clearAndMergeWhitespace(2);
            self::assertTrue($list->is(2, T_WHITESPACE));
            self::assertTrue($list->isEmpty(3));
        }
    }
}
