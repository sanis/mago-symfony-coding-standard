<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Imports;

use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rewrite\Token;
use Sanis\MagoSymfony\Syntax\ClassBodies;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * The token list of the import rules. Its roles say what names and imports
 * stand for, and where it differs from {@see Code}, it behaves as PHP-CS-Fixer's
 * `Tokens` in the ported algorithms. It never refuses a file, as these rules
 * also read files that do not parse.
 *
 * Ported from PHP-CS-Fixer (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class Buffer extends Code
{
    /** The line ending PHP-CS-Fixer writes under Symfony's configuration, whatever the file uses. */
    public const LINE_ENDING = "\n";

    /** The `namespace` of a relative name such as `namespace\Foo`. */
    public const NAMESPACE_OPERATOR = -1;

    /** The name of a named argument, which names no class, function or constant. */
    public const ARGUMENT_NAME = -2;

    /**
     * By kind alone, whatever the role: a parenthesis of a declared type has one, too.
     */
    public function is(?int $index, int|string ...$kinds): bool
    {
        if (null === $index || !isset($this->tokens[$index])) {
            return false;
        }

        $token = $this->tokens[$index];
        foreach ($kinds as $kind) {
            if ($token->id === (is_int($kind) ? $kind : ord($kind))) {
                return true;
            }
        }

        return false;
    }

    public function hasRole(?int $index, string ...$roles): bool
    {
        return null !== $index && isset($this->tokens[$index]) && in_array($this->tokens[$index]->role, $roles, true);
    }

    /** As in PHP-CS-Fixer, a removed token counts as whitespace. */
    public function isWhitespace(int $index, string $characters = " \t\n\r\0\x0B"): bool
    {
        $token = $this->tokens[$index] ?? null;

        return null !== $token && (T_WHITESPACE === $token->id || '' === $token->text) && '' === trim($token->text, $characters);
    }

    public function nonEmptySibling(int $index, int $direction): ?int
    {
        return $this->sibling($index, $direction, []);
    }

    public function nextNonWhitespace(int $index): ?int
    {
        return $this->sibling($index, 1, [T_WHITESPACE]);
    }

    /** The bracket closing the `(`, `[`, `{` or `#[` at `$open`, or the last token. */
    public function blockEnd(int $open): int
    {
        $closing = match ($this->tokens[$open]->text) {
            '(' => ')',
            '[', '#[' => ']',
            default => '}',
        };
        $openings = match ($closing) {
            ')' => ['('],
            ']' => ['[', T_ATTRIBUTE],
            '}' => ['{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES],
        };
        $depth = 0;
        for ($i = $open, $count = count($this->tokens); $i < $count; ++$i) {
            if ($this->is($i, ...$openings)) {
                ++$depth;
            } elseif ($this->is($i, $closing) && 0 === --$depth) {
                return $i;
            }
        }

        return count($this->tokens) - 1;
    }

    /**
     * Without an id, the token keeps its kind and role: these rules rewrite
     * names and docblocks by their text.
     */
    public function set(int $index, string $text, ?int $id = null): void
    {
        if (null === $id) {
            $this->replaced($index)->text = $text;
        } else {
            parent::set($index, $text, $id);
        }
    }

    public function override(int $start, int $end, Token ...$tokens): void
    {
        array_splice($this->tokens, $start, $end - $start + 1, $tokens);
        $this->touched = true;
    }

    /** Makes the whitespace at `$index` read `$whitespace`. */
    public function ensureWhitespace(int $index, string $whitespace): void
    {
        if ('' === $whitespace) {
            $this->clear($index);
        } else {
            $this->set($index, $whitespace, T_WHITESPACE);
        }
    }

    protected function tokenize(string $code): array
    {
        $source = new Tokens($code);
        $bodies = new ClassBodies($source);
        $tokens = [];

        foreach ($source->all as $index => $token) {
            if ($token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE])) {
                array_push($tokens, ...self::nameParts($token, T_NAME_RELATIVE === $token->id ? self::NAMESPACE_OPERATOR : T_STRING));

                continue;
            }

            $added = new Token($token->id, $token->text, $token->pos);
            if (T_USE === $token->id) {
                $next = $source->next($index);
                $added->role = match (true) {
                    null !== $next && '(' === $source->all[$next]->text => 'lambda',
                    $bodies->isMember($index) => 'trait',
                    default => 'import',
                };
            } elseif (T_NAMESPACE === $token->id) {
                $previous = $source->previous($index);
                $next = $source->next($index);
                $startsStatement = null === $previous || $source->is($previous, ord(';'), ord('}'), T_CLOSE_TAG, T_INLINE_HTML);
                $isNamed = $source->is($next, T_STRING, T_NAME_QUALIFIED) && !$source->is($previous, T_DOUBLE_COLON);
                if (!($startsStatement || $isNamed) || $source->is($next, T_AS)) {
                    $added->id = T_STRING;
                }
            }

            $tokens[] = $added;
        }

        return $tokens;
    }

    protected function assignRoles(): void
    {
        $this->markArgumentNames();
        $this->markImports();
        (new TypePositions($this))->mark();
    }

    private function markArgumentNames(): void
    {
        foreach ($this->tokens as $index => $token) {
            if (!$this->is($index, ':')) {
                continue;
            }

            $name = $this->previous($index);
            if (null !== $name && $this->is($name, T_STRING) && $this->is($this->previous($name), ',', '(')) {
                $this->tokens[$name]->id = self::ARGUMENT_NAME;
            }
        }
    }

    /** Gives `function` and `const` of an import, and the braces of a group, their role. */
    private function markImports(): void
    {
        foreach ($this->tokens as $index => $token) {
            if ('import' !== $token->role) {
                continue;
            }

            $keyword = (int) $this->next($index);
            if ($this->is($keyword, T_FUNCTION, T_CONST)) {
                $this->tokens[$keyword]->role = T_FUNCTION === $this->tokens[$keyword]->id ? 'function-import' : 'const-import';
            }

            if (!$this->isStatement($index)) {
                $token->role = null;

                continue;
            }

            $grouped = false;
            for ($i = $this->next($index); null !== $i && !$this->is($i, ';', T_CLOSE_TAG); $i = $this->next($i)) {
                if ($this->is($i, T_FUNCTION, T_CONST)) {
                    $this->tokens[$i]->role = T_FUNCTION === $this->tokens[$i]->id ? 'function-import' : 'const-import';
                } elseif ('{' === $this->tokens[$i]->text) {
                    $this->tokens[$i]->role = 'group-open';
                    $grouped = true;
                } elseif ($grouped && '}' === $this->tokens[$i]->text) {
                    $this->tokens[$i]->role = 'group-close';
                }
            }
        }
    }

    private function isStatement(int $use): bool
    {
        $end = $this->nextOf($use, ';', T_CLOSE_TAG);

        return null !== $end && self::parses('<?php '.$this->partialCode($use, $end));
    }
}
