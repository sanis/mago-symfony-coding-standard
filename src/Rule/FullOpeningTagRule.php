<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `full_opening_tag`: PHP code opens with `<?php` or `<?=`.
 *
 * A short `<?` before whitespace is inline HTML unless `short_open_tag` is on;
 * it is completed all the same, one after another, as what it opens decides
 * whether a later `<?` is code, a string or a comment.
 *
 * Ported from `FullOpeningTagFixer` (MIT, see THIRD_PARTY_NOTICES.md). Unlike
 * it, leaves a file alone that would no longer parse.
 */
final class FullOpeningTagRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'full_opening_tag';
    }

    protected function name(): string
    {
        return 'Full opening tag';
    }

    protected function message(): string
    {
        return 'Open PHP code with `<?php`.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $code = $file->contents;
        if (!str_contains($code, '<?')) {
            return;
        }

        // How many bytes give way to `<?php`, by offset in the code as written.
        $tags = [];
        // Where short tags are completed, by their offset in the code with those before completed.
        $completed = [];
        for ($short = $this->shortTag($tokens); null !== $short; $short = $this->shortTag(new Tokens($code))) {
            $tags[$short - (3 * count($completed))] = 2;
            $completed[] = $short;
            $code = substr_replace($code, 'php', $short + 2, 0);
        }

        // `<?PHP` and the like.
        foreach ([] === $completed ? $tokens->all : (new Tokens($code))->all as $token) {
            if ($token->is(T_OPEN_TAG) && 0 === strncasecmp($token->text, '<?php', 5) && !str_starts_with($token->text, '<?php')) {
                $before = array_filter($completed, static fn (int $at): bool => $at < $token->pos);
                $tags[$token->pos - (3 * count($before))] = 5;
            }
        }

        if ([] === $tags || !$this->parses($code) && $this->parses($file->contents)) {
            return;
        }

        krsort($tags);
        $rewrite = new Rewrite($tokens);
        $first = null;
        foreach ($tokens->all as $index => $token) {
            $text = $token->text;
            foreach ($tags as $offset => $length) {
                if ($offset >= $token->pos && $offset < ($token->pos + strlen($token->text))) {
                    $text = substr_replace($text, '<?php', $offset - $token->pos, $length);
                }
            }

            if ($text !== $token->text) {
                $rewrite->replace($index, $text);
                $first ??= $index;
            }
        }

        if (null !== $first) {
            yield $first => $rewrite;
        }
    }

    /** The offset of the first `<?` that stands before whitespace or the end of the code. */
    private function shortTag(Tokens $tokens): ?int
    {
        $code = implode('', array_column($tokens->all, 'text'));
        foreach ($tokens->all as $index => $token) {
            // With `short_open_tag` on, the tag is a token and what follows it another.
            if ($token->is(T_OPEN_TAG) && '<?' === $token->text) {
                if ($this->endsTag($code, $token->pos + 2)) {
                    return $token->pos;
                }

                continue;
            }

            if ($token->is(T_INLINE_HTML)) {
                $end = $token->pos + strlen($token->text);
                for ($at = strpos($code, '<?', $token->pos); false !== $at && $at < $end; $at = strpos($code, '<?', $at + 2)) {
                    if ($this->endsTag($code, $at + 2)) {
                        return $at;
                    }
                }
            }
        }

        return null;
    }

    private function endsTag(string $code, int $offset): bool
    {
        return Preg::match('/^(?=\s|$)/D', substr($code, $offset));
    }

    private function parses(string $code): bool
    {
        try {
            \PhpToken::tokenize($code, \TOKEN_PARSE);

            return true;
        } catch (\CompileError) {
            return false;
        }
    }
}
