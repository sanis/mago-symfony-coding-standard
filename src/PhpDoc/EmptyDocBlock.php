<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\CommentRemoval;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * Mago gives every rule the original source. A rule removing the last tag
 * must include cleanup in its own edit when no_empty_phpdoc is active.
 * The SDK supplies a fresh SourceFile per request, even for identical text.
 */
final class EmptyDocBlock
{
    /** @var \WeakReference<SourceFile>|null */
    private static ?\WeakReference $enabled = null;

    public static function enable(SourceFile $file): void
    {
        self::$enabled = \WeakReference::create($file);
    }

    public static function enabled(SourceFile $file): bool
    {
        return self::$enabled?->get() === $file;
    }

    public static function matches(string $text): bool
    {
        return Preg::match('#^/\*\*[\s*]*\*/$#', $text);
    }

    /** @return array{int, int, string} */
    public static function cleanup(SourceFile $file, Tokens $tokens, int $index, string $text): array
    {
        $token = $tokens->all[$index];
        $start = $token->pos;
        $end = $start + strlen($token->text);
        $original = [$start, $end, $text];
        if (!self::enabled($file) || $text === $token->text || self::matches($token->text) || '' !== $text && !self::matches($text)) {
            return $original;
        }

        $gone = CommentRemoval::docBlocks($tokens);
        unset($gone[$index]);
        if (CommentRemoval::joinTokens($tokens, $gone, [$index => ''])) {
            return $original;
        }

        $before = $tokens->all[$index - 1] ?? null;
        $after = $tokens->all[$index + 1] ?? null;
        if (null !== $before && null !== $after && $after->is(T_WHITESPACE)) {
            if ($before->is([T_OPEN_TAG, T_WHITESPACE]) && Preg::match('/\R(\h*)\z/', $before->text, $indent) && Preg::match('/^\h*\R/', $after->text, $line)) {
                $start -= strlen($indent[1]);
                $end += strlen($line[0]);
            } elseif ($before->is([T_OPEN_TAG, T_WHITESPACE, '(']) && Preg::match('/^\h+/', $after->text, $space)) {
                $end += strlen($space[0]);
            }
        }

        return [$start, $end, ''];
    }
}
