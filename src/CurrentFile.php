<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Imports\Buffer;
use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Syntax\ClassBodies;
use Sanis\MagoSymfony\Syntax\ClassElements;
use Sanis\MagoSymfony\Syntax\Declarations;
use Sanis\MagoSymfony\Syntax\Nodes;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * The token lists of the file Mago is asking about, and what is read from them,
 * built once for all rules. Only the last file is kept, so pass the contents of the file as
 * it is; construct the lists of any other code yourself. Nothing is kept of a
 * very large file, whose lists together would take hundreds of megabytes.
 */
final class CurrentFile
{
    /** In bytes. */
    private const LARGEST_KEPT = 262_144;

    private static ?self $last = null;

    private ?Tokens $tokens = null;

    private ?Code $code = null;

    private ?Buffer $buffer = null;

    private ?ClassElements $classElements = null;

    private ?ClassBodies $classBodies = null;

    private ?Declarations $declarations = null;

    private ?Nodes $nodes = null;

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

    public static function classElements(Tokens $tokens): ClassElements
    {
        $file = self::holding($tokens);

        return null === $file ? new ClassElements($tokens) : ($file->classElements ??= new ClassElements($tokens));
    }

    public static function classBodies(Tokens $tokens): ClassBodies
    {
        $file = self::holding($tokens);

        return null === $file ? new ClassBodies($tokens) : ($file->classBodies ??= new ClassBodies($tokens));
    }

    public static function declarations(Tokens $tokens): Declarations
    {
        $file = self::holding($tokens);

        return null === $file ? new Declarations($tokens) : ($file->declarations ??= new Declarations($tokens));
    }

    public static function nodes(Tokens $tokens, SourceFile $source): Nodes
    {
        $file = self::holding($tokens);
        if (null === $file) {
            return new Nodes($tokens, $source);
        }

        // Another request brings another tree, even for the same contents.
        if ($file->nodes?->file !== $source) {
            $file->nodes = new Nodes($tokens, $source);
        }

        return $file->nodes;
    }

    /** The kept file, if these are its tokens. */
    private static function holding(Tokens $tokens): ?self
    {
        return self::$last?->tokens === $tokens ? self::$last : null;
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
