<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\CurrentFile;

/** Rules share what is built for a file, so none may see another's changes. */
final class CurrentFileTest extends TestCase
{
    private const CODE = "<?php\n\nuse A\\B;\n\n\$a = 1;\n";

    public function testEachCopyOfTheCodeIsChangedAlone(): void
    {
        $first = CurrentFile::code(self::CODE);
        $first->set(1, "\n\n\n", T_WHITESPACE);
        $first->insert(1, $first->token(1));

        self::assertNotSame([], $first->edits());
        $second = CurrentFile::code(self::CODE);
        self::assertSame(self::CODE, $second->partialCode(0, $second->count() - 1));
    }

    public function testEachCopyOfTheImportTokensIsChangedAlone(): void
    {
        $first = CurrentFile::buffer(self::CODE);
        // Without an id, a token is rewritten rather than replaced by another kind.
        $first->set(2, 'USE');

        self::assertNotSame([], $first->edits());
        $second = CurrentFile::buffer(self::CODE);
        self::assertSame(self::CODE, $second->partialCode(0, $second->count() - 1));
    }

    public function testTheListsOfAFileAreBuiltOnce(): void
    {
        self::assertSame(CurrentFile::tokens(self::CODE), CurrentFile::tokens(self::CODE));
    }

    public function testNothingIsKeptOfAVeryLargeFile(): void
    {
        $code = "<?php\n\n".str_repeat("\$a = 1;\n", 40_000);

        self::assertNotSame(CurrentFile::tokens($code), CurrentFile::tokens($code));
    }
}
