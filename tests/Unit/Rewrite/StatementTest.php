<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rewrite;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rewrite\Statement;

/** The extents expected here follow PHP's grammar, written out by hand. */
final class StatementTest extends TestCase
{
    /** @return iterable<string, array{string, string, list<array{string, string}>, ?string}> */
    public static function statements(): iterable
    {
        yield 'a closure in an expression' => ['$a = function () { b(); }; c();', '$a = function () { b(); };', [], null];
        yield 'an empty statement before an else' => [';else x();', ';', [], 'else'];
        yield 'a dangling else goes to the nearest if' => [
            'if ($a) if ($b) x(); else y(); z();',
            'if ($a) if ($b) x(); else y();',
            [['if', 'if ($b) x(); else y();']],
            null,
        ];
        yield 'a closure in a condition' => [
            'if (f(function () { if ($c) {} })) { x(); } elseif ($d) y(); else { z(); }',
            'if (f(function () { if ($c) {} })) { x(); } elseif ($d) y(); else { z(); }',
            [['if', '{ x(); }'], ['elseif', 'y();'], ['else', '{ z(); }']],
            null,
        ];
        yield 'the loop after a do is not part of it' => [
            'do f(); while ($a); while ($b) g();',
            'do f(); while ($a);',
            [['do', 'f();'], ['while', ';']],
            null,
        ];
        yield 'alternative syntax with nested blocks' => [
            'if ($a): if ($b): else: endif; elseif ($c): foreach ($d as $e): endforeach; else: x(); endif; y();',
            'if ($a): if ($b): else: endif; elseif ($c): foreach ($d as $e): endforeach; else: x(); endif;',
            [['if', ': if ($b): else: endif;'], ['elseif', ': foreach ($d as $e): endforeach;'], ['else', ': x();']],
            null,
        ];
        yield 'an alternative if before an outer else' => [
            'if ($b): x(); endif; else y();',
            'if ($b): x(); endif;',
            [['if', ': x();']],
            'else',
        ];
        yield 'a braceless loop around an alternative if' => [
            'foreach ($q as $b) if ($c): x(); endif; else y();',
            'foreach ($q as $b) if ($c): x(); endif;',
            [['foreach', 'if ($c): x(); endif;']],
            'else',
        ];
        yield 'a body that starts with a parenthesis' => [
            'if ($a) x(); else ($b)->y(); z();',
            'if ($a) x(); else ($b)->y();',
            [['if', 'x();'], ['else', '($b)->y();']],
            null,
        ];
        yield 'try' => [
            'try { a(); } catch (E $e) { b(); } finally { c(); } d();',
            'try { a(); } catch (E $e) { b(); } finally { c(); }',
            [['try', '{ a(); }'], ['catch', '{ b(); }'], ['finally', '{ c(); }']],
            null,
        ];
        yield 'a closing tag between a body and its else' => [
            'if ($a) x() ?><?php else y(); z();',
            'if ($a) x() ?><?php else y();',
            [['if', 'x() ?>'], ['else', 'y();']],
            null,
        ];
    }

    /** @param list<array{string, string}> $parts */
    #[DataProvider('statements')]
    public function testFindsTheExtent(string $source, string $whole, array $parts, ?string $outerElse): void
    {
        $code = new Code('<?php '.$source);
        $statement = Statement::at($code, 1);

        self::assertNotNull($statement);
        self::assertSame($whole, trim($code->partialCode(1, $statement->end)));
        self::assertSame(
            $parts,
            array_map(
                static fn (array $part): array => [$code->token($part['keyword'])->text, trim($code->partialCode($part['body'], $part['end']))],
                $statement->parts,
            ),
        );
        self::assertSame($outerElse, null === $statement->outerElse ? null : $code->token($statement->outerElse)->text);
    }

    public function testDoesNotGuessPastALabel(): void
    {
        self::assertNull(Statement::at(new Code('<?php if ($a) l: f();'), 1));
    }
}
