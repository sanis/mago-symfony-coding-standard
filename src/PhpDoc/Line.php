<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

/**
 * One physical line of a docblock, including its line ending.
 *
 * Ported from PHP-CS-Fixer's `DocBlock\Line` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class Line
{
    public function __construct(
        public string $content,
    ) {
    }

    public function containsUsefulContent(): bool
    {
        return preg_match('/\*\s*\S+/', $this->content) === 1 && trim(str_replace(['/', '*'], ' ', $this->content)) !== '';
    }

    /** A line with a tag is the first line of an annotation. */
    public function containsATag(): bool
    {
        return preg_match('/\*\s*@/', $this->content) === 1;
    }

    public function isTheStart(): bool
    {
        return str_contains($this->content, '/**');
    }

    public function isTheEnd(): bool
    {
        return str_contains($this->content, '*/');
    }

    /** Empties the line but keeps its place, so line numbers stay valid while editing. */
    public function remove(): void
    {
        $this->content = '';
    }

    /** Appends an empty ` *` line with the same indentation. */
    public function addBlank(): void
    {
        if (preg_match('/^(\h*\*)[^\r\n]*(\r?\n)$/', $this->content, $matches) === 1) {
            $this->content .= $matches[1].$matches[2];
        }
    }
}
