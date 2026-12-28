<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony;

use Sanis\MagoSymfony\Imports\Buffer;
use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * The token lists of the file Mago is asking about, built once for all rules
 * that read it. Only the last file is kept, so pass the contents of the file as
 * it is; construct the lists of any other code yourself. Nothing is kept of a
 * very large file, whose lists together would take hundreds of megabytes.
 */
final class CurrentFile
{
    /** In bytes. A file this large has about a quarter of a million tokens. */
    private const LARGEST_KEPT = 262_144;

    private static ?self $last = null;

    private ?Tokens $tokens = null;

    private ?Code $code = null;

    private ?Buffer $buffer = null;

    private function __construct(
        private readonly string $contents,
    ) {
    }

    /** Shared by all rules: none of them changes a token. */
    public static function tokens(string $contents): Tokens
    {
        $file = self::of($contents);

        return null === $file ? new Tokens($contents) : ($file->tokens ??= new Tokens($contents));
    }

    /** A copy of the caller's own, to change. */
    public static function code(string $contents): Code
    {
        $file = self::of($contents);

        return null === $file ? new Code($contents) : clone ($file->code ??= new Code($contents));
    }

    /** A copy of the caller's own, to change. */
    public static function buffer(string $contents): Buffer
    {
        $file = self::of($contents);

        return null === $file ? new Buffer($contents) : clone ($file->buffer ??= new Buffer($contents));
    }

    private static function of(string $contents): ?self
    {
        if (strlen($contents) > self::LARGEST_KEPT) {
            return self::$last = null;
        }

        if (self::$last?->contents !== $contents) {
            self::$last = new self($contents);
        }

        return self::$last;
    }
}
