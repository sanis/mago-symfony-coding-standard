<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Imports;

use Sanis\MagoSymfony\Syntax\ClassBodies;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * The tokens of a file, as PHP-CS-Fixer splits them, to be changed in place.
 *
 * A namespaced name is split into its parts and separators. A removed token
 * keeps its place, empty. The methods behave like those of the same name in
 * PHP-CS-Fixer's `Tokens`, so that its algorithms can be ported line by line.
 *
 * Ported from PHP-CS-Fixer (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class Buffer
{
    /** The line ending PHP-CS-Fixer writes under Symfony's configuration, whatever the file uses. */
    public const LINE_ENDING = "\n";

    private const IGNORED = [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT];

    /** @var list<Token> */
    private array $tokens = [];

    public function __construct(
        public readonly string $code,
    ) {
        $source = new Tokens($code);
        $bodies = new ClassBodies($source);

        foreach ($source->all as $index => $token) {
            if ($token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE])) {
                $this->addName($token);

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

            $this->tokens[] = $added;
        }

        $this->markArgumentNames();
        $this->markImports();
        (new TypePositions($this))->mark();
    }

    public static function parses(string $code): bool
    {
        try {
            \PhpToken::tokenize($code, \TOKEN_PARSE);

            return true;
        } catch (\CompileError) {
            return false;
        }
    }

    public function count(): int
    {
        return count($this->tokens);
    }

    public function at(int $index): Token
    {
        return $this->tokens[$index];
    }

    public function text(?int $index): string
    {
        return null === $index ? '' : $this->tokens[$index]->text ?? '';
    }

    /** Whether the token is of one of these kinds, or is one of these characters of the syntax. */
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

    public function isEmpty(int $index): bool
    {
        return '' === $this->tokens[$index]->text;
    }

    public function isComment(int $index): bool
    {
        return $this->is($index, T_COMMENT, T_DOC_COMMENT);
    }

    /** As in PHP-CS-Fixer, a removed token counts as whitespace. */
    public function isWhitespace(int $index, string $characters = " \t\n\r\0\x0B"): bool
    {
        $token = $this->tokens[$index] ?? null;

        return null !== $token && (T_WHITESPACE === $token->id || '' === $token->text) && '' === trim($token->text, $characters);
    }

    public function next(int $index): ?int
    {
        for ($i = $index + 1, $count = count($this->tokens); $i < $count; ++$i) {
            if ('' !== $this->tokens[$i]->text && !in_array($this->tokens[$i]->id, self::IGNORED, true)) {
                return $i;
            }
        }

        return null;
    }

    public function previous(int $index): ?int
    {
        for ($i = $index - 1; $i >= 0; --$i) {
            if ('' !== $this->tokens[$i]->text && !in_array($this->tokens[$i]->id, self::IGNORED, true)) {
                return $i;
            }
        }

        return null;
    }

    public function nonEmptySibling(int $index, int $direction): ?int
    {
        for ($i = $index + $direction; isset($this->tokens[$i]); $i += $direction) {
            if ('' !== $this->tokens[$i]->text) {
                return $i;
            }
        }

        return null;
    }

    public function nextNonWhitespace(int $index): ?int
    {
        for ($i = $index + 1, $count = count($this->tokens); $i < $count; ++$i) {
            if (!$this->isWhitespace($i)) {
                return $i;
            }
        }

        return null;
    }

    public function previousNonWhitespace(int $index): ?int
    {
        for ($i = $index - 1; $i >= 0; --$i) {
            if (!$this->isWhitespace($i)) {
                return $i;
            }
        }

        return null;
    }

    public function nextOf(int $index, int|string ...$kinds): ?int
    {
        for ($i = $index + 1, $count = count($this->tokens); $i < $count; ++$i) {
            if ($this->is($i, ...$kinds)) {
                return $i;
            }
        }

        return null;
    }

    public function previousOf(int $index, int|string ...$kinds): ?int
    {
        for ($i = $index - 1; $i >= 0; --$i) {
            if ($this->is($i, ...$kinds)) {
                return $i;
            }
        }

        return null;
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
            } elseif ($this->is($i, $closing) && --$depth === 0) {
                return $i;
            }
        }

        return count($this->tokens) - 1;
    }

    public function partialCode(int $start, int $end): string
    {
        $code = '';
        for ($i = $start; $i <= $end; ++$i) {
            $code .= $this->tokens[$i]->text;
        }

        return $code;
    }

    public function set(int $index, string $text, ?int $id = null): void
    {
        $this->tokens[$index]->text = $text;
        if (null !== $id) {
            $this->tokens[$index]->id = $id;
            $this->tokens[$index]->role = null;
        }
    }

    public function clear(int $index): void
    {
        $this->set($index, '', 0);
    }

    public function insert(int $index, Token ...$tokens): void
    {
        array_splice($this->tokens, $index, 0, $tokens);
    }

    public function override(int $start, int $end, Token ...$tokens): void
    {
        array_splice($this->tokens, $start, $end - $start + 1, $tokens);
    }

    public function clearAndMergeWhitespace(int $index): void
    {
        $this->clear($index);
        if ($index === (count($this->tokens) - 1)) {
            return;
        }

        $next = $this->nonEmptySibling($index, 1);
        if (null === $next || !$this->isWhitespace($next)) {
            return;
        }

        $previous = (int) $this->nonEmptySibling($index, -1);
        if ($this->isWhitespace($previous)) {
            $this->set($previous, $this->tokens[$previous]->text.$this->tokens[$next]->text);
        } elseif ($this->isEmpty($previous + 1)) {
            $this->set($previous + 1, $this->tokens[$next]->text, T_WHITESPACE);
        }

        $this->clear($next);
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

    /**
     * What changed, against the code as it was read.
     *
     * @return list<array{int, int, string}> start and end offset, and the new text
     */
    public function edits(): array
    {
        $edits = [];
        $from = 0;
        $text = '';
        foreach ($this->tokens as $token) {
            if (null !== $token->pos && $token->isUnchanged()) {
                if (substr($this->code, $from, $token->pos - $from) !== $text) {
                    $edits[] = [$from, $token->pos, $text];
                }

                $from = $token->pos + strlen($token->text);
                $text = '';
            } else {
                $text .= $token->text;
            }
        }

        if (substr($this->code, $from) !== $text) {
            $edits[] = [$from, strlen($this->code), $text];
        }

        return $edits;
    }

    private function addName(\PhpToken $name): void
    {
        $pos = $name->pos;
        foreach (preg_split('/(\\\\)/', $name->text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $i => $part) {
            $id = match (true) {
                '\\' === $part => T_NS_SEPARATOR,
                0 === $i && T_NAME_RELATIVE === $name->id => Token::NAMESPACE_OPERATOR,
                default => T_STRING,
            };
            $this->tokens[] = new Token($id, $part, $pos);
            $pos += strlen($part);
        }
    }

    private function markArgumentNames(): void
    {
        foreach ($this->tokens as $index => $token) {
            if (!$this->is($index, ':')) {
                continue;
            }

            $name = $this->previous($index);
            if (null !== $name && $this->is($name, T_STRING) && $this->is($this->previous($name), ',', '(')) {
                $this->tokens[$name]->id = Token::ARGUMENT_NAME;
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
