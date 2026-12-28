<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rewrite;

/**
 * The tokens of one file, changeable in place.
 *
 * It offers the operations of PHP-CS-Fixer's `Tokens` that the ported fixers
 * need, with the same meaning: a removed token stays as an empty one, and the
 * searches skip it. Braces, brackets and colons that PHP-CS-Fixer turns into
 * token kinds of their own do not match their character here either. The import
 * rules use {@see \Sanis\MagoSymfony\Imports\Buffer}, which tells other things
 * apart.
 *
 * A clone shares the tokens with the original, so a token of the list is never
 * changed: it is replaced by a changed copy.
 *
 * Modelled on `PhpCsFixer\Tokenizer\Tokens` (MIT, see THIRD_PARTY_NOTICES.md).
 */
class Code
{
    private const IGNORED = [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT];

    private const AMPERSANDS = [T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG, T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG];

    /** Characters whose {@see Token::$role} makes them something else. */
    private const OTHER_ROLES = ['dynamic', 'group', 'array', 'type', 'instantiation', 'hook'];

    /** @var list<Token> */
    protected array $tokens;

    private int $change = 0;

    /** Whether any token has been changed or added. */
    protected bool $touched = false;

    /** @var array<int, int> the offset each change is reported at */
    private array $anchors = [];

    public function __construct(
        public readonly string $original,
    ) {
        $this->tokens = $this->tokenize($original);
        $this->assignRoles();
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

    public function token(int $index): Token
    {
        return $this->tokens[$index];
    }

    /**
     * Whether the token is one of the kinds: a token id, or the text of a
     * punctuation character.
     */
    public function is(?int $index, int|string ...$kinds): bool
    {
        if (null === $index || !isset($this->tokens[$index])) {
            return false;
        }

        $token = $this->tokens[$index];
        foreach ($kinds as $kind) {
            if (is_int($kind)) {
                if ($token->id === $kind) {
                    return true;
                }
            } elseif (
                $token->text === $kind
                && (
                    $token->id === ord($kind[0])
                    || '&' === $kind
                    && in_array($token->id, self::AMPERSANDS, true)
                )
                && !in_array($token->role, self::OTHER_ROLES, true)
            ) {
                return true;
            }
        }

        return false;
    }

    public function isComment(int $index): bool
    {
        return $this->is($index, T_COMMENT, T_DOC_COMMENT);
    }

    public function isEmpty(int $index): bool
    {
        return isset($this->tokens[$index]) && '' === $this->tokens[$index]->text;
    }

    /** The next token that is neither whitespace nor a comment. */
    public function next(int $index): ?int
    {
        return $this->sibling($index, 1, self::IGNORED);
    }

    /** The previous token that is neither whitespace nor a comment. */
    public function previous(int $index): ?int
    {
        return $this->sibling($index, -1, self::IGNORED);
    }

    public function isClassNameOrAnonymousClass(int $index): bool
    {
        $previous = $this->previous($index);
        if ($this->is($previous, T_DOUBLE_COLON)) {
            return true;
        }

        if ($this->is($previous, T_READONLY)) {
            $previous = $this->previous((int) $previous);
        }

        while (null !== $previous && ']' === $this->tokens[$previous]->text) {
            $previous = $this->previous($this->blockStart($previous));
        }

        return $this->is($previous, T_NEW);
    }

    public function previousNonWhitespace(int $index): ?int
    {
        return $this->sibling($index, -1, [T_WHITESPACE]);
    }

    public function previousNonEmpty(int $index): ?int
    {
        return $this->sibling($index, -1, []);
    }

    public function nextNonEmpty(int $index): ?int
    {
        return $this->sibling($index, 1, []);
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

    public function isBlockStart(int $index): bool
    {
        $token = $this->tokens[$index];

        return (
            '' !== $token->text
                && in_array($token->id, [ord('('), ord('['), ord('{'), T_ATTRIBUTE, T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true)
        );
    }

    public function isBlockEnd(int $index): bool
    {
        $token = $this->tokens[$index];

        return '' !== $token->text && in_array($token->id, [ord(')'), ord(']'), ord('}')], true);
    }

    /** The index of the bracket closing the one at `$open`. */
    public function blockEnd(int $open): int
    {
        $depth = 0;
        for ($i = $open, $count = count($this->tokens); $i < $count; ++$i) {
            if ($this->isBlockStart($i)) {
                ++$depth;
            } elseif ($this->isBlockEnd($i) && 0 === --$depth) {
                return $i;
            }
        }

        throw new Unfixable('A bracket is not closed.');
    }

    /** The index of the bracket opening the one at `$close`. */
    public function blockStart(int $close): int
    {
        $depth = 0;
        for ($i = $close; $i >= 0; --$i) {
            if ($this->isBlockEnd($i)) {
                ++$depth;
            } elseif ($this->isBlockStart($i) && 0 === --$depth) {
                return $i;
            }
        }

        throw new Unfixable('A bracket is not opened.');
    }

    /**
     * Starts a change: what is edited from here on belongs together, and is
     * reported at the token at `$index`.
     */
    public function change(int $index): void
    {
        $this->change = count($this->anchors) + 1;
        $this->anchors[$this->change] = $this->offsetNear($index);
    }

    public function clear(int $index): void
    {
        $this->set($index, '', 0);
    }

    public function set(int $index, string $text, int $id = 0): void
    {
        $token = $this->replaced($index);
        $token->text = $text;
        $token->id = 0 === $id && 1 === strlen($text) ? ord($text) : $id;
        $token->role = '';
        $token->change = $this->change;
    }

    /** Removes a token and joins the whitespace on both sides of it. */
    public function clearAndMergeWhitespace(int $index): void
    {
        $this->clear($index);

        $next = $this->nextNonEmpty($index);
        if (null === $next || !$this->is($next, T_WHITESPACE)) {
            return;
        }

        $previous = $this->previousNonEmpty($index);
        if (null !== $previous && $this->is($previous, T_WHITESPACE)) {
            $this->set($previous, $this->tokens[$previous]->text.$this->tokens[$next]->text, T_WHITESPACE);
        } elseif (null !== $previous && $this->isEmpty($previous + 1)) {
            $this->set($previous + 1, $this->tokens[$next]->text, T_WHITESPACE);
        }

        $this->clear($next);
    }

    public function insert(int $index, Token ...$tokens): void
    {
        $added = [];
        foreach ($tokens as $token) {
            $token = clone $token;
            $token->change = $this->change;
            $added[] = $token;
        }

        array_splice($this->tokens, $index, 0, $added);
        $this->touched = true;
    }

    /** Puts a copy of the token in its place, to change. */
    final protected function replaced(int $index): Token
    {
        assert(isset($this->tokens[$index]));
        $this->touched = true;

        return $this->tokens[$index] = clone $this->tokens[$index];
    }

    /** @return list<Token> copies of the tokens of a range, as inserted tokens */
    public function copy(int $start, int $end): array
    {
        $copies = [];
        for ($i = $start; $i <= $end; ++$i) {
            $token = $this->tokens[$i];
            if ('' !== $token->text) {
                $copies[] = new Token($token->id, $token->text, role: $token->role);
            }
        }

        return $copies;
    }

    public function text(?int $index): string
    {
        return null === $index ? '' : $this->tokens[$index]->text ?? '';
    }

    public function partialCode(int $start, int $end): string
    {
        $text = '';
        for ($i = $start; $i <= $end; ++$i) {
            $text .= $this->tokens[$i]->text;
        }

        return $text;
    }

    /**
     * What changed, against the code as it was read.
     *
     * @return list<array{int, int, string}> start and end offset, and the new text
     */
    public function edits(): array
    {
        return array_column($this->regions(), 0);
    }

    /**
     * What has changed, as replacements of parts of the file. Changes that
     * touch the same part come as one group.
     *
     * @return list<array{offset: int, edits: list<array{int, int, string}>}> start, end and new text of each edit
     */
    public function groups(): array
    {
        $regions = [];
        foreach ($this->regions() as [[$start, $end, $new], $changes]) {
            [$from, $to, $text] = self::trim(substr($this->original, $start, $end - $start), $new);
            $regions[] = [[$start + $from, $start + $to, $text], $changes];
        }

        return $this->group($regions);
    }

    /**
     * The parts of the file that differ, each with the changes that touched it.
     *
     * @return list<array{array{int, int, string}, list<int>}>
     */
    private function regions(): array
    {
        if (!$this->touched) {
            return [];
        }

        $regions = [];
        $start = 0;
        $new = '';
        $changes = [];
        $flush = function (int $end) use (&$regions, &$start, &$new, &$changes): void {
            if (substr($this->original, $start, $end - $start) !== $new) {
                $regions[] = [[$start, $end, $new], array_keys($changes)];
            }

            $new = '';
            $changes = [];
        };

        foreach ($this->tokens as $token) {
            if (null !== $token->offset && $token->text === $token->original) {
                $flush($token->offset);
                $start = $token->offset + strlen($token->text);

                continue;
            }

            $new .= $token->text;
            if (0 !== $token->change) {
                $changes[$token->change] = true;
            }
        }

        $flush(strlen($this->original));

        return $regions;
    }

    /**
     * @param list<array{array{int, int, string}, list<int>}> $regions
     *
     * @return list<array{offset: int, edits: list<array{int, int, string}>}>
     */
    private function group(array $regions): array
    {
        $parent = [];
        foreach ($regions as [, $changes]) {
            foreach ($changes as $change) {
                $parent[self::root($parent, $change)] = self::root($parent, $changes[0]);
            }
        }

        $groups = [];
        foreach ($regions as [$edit, $changes]) {
            $change = [] === $changes ? 0 : self::root($parent, $changes[0]);
            $groups[$change] ??= ['offset' => $this->anchors[$change] ?? $edit[0], 'edits' => []];
            $groups[$change]['edits'][] = $edit;
        }

        return array_values($groups);
    }

    /** @param array<int, int> $parent the change each merged change belongs to */
    private static function root(array $parent, int $change): int
    {
        while (($parent[$change] ?? $change) !== $change) {
            $change = $parent[$change];
        }

        return $change;
    }

    /**
     * Leaves out what the old and the new text share at both ends.
     *
     * @return array{int, int, string} start and end in the old text, and the replacement
     */
    private static function trim(string $old, string $new): array
    {
        $limit = min(strlen($old), strlen($new));
        $head = 0;
        while ($head < $limit && $old[$head] === $new[$head]) {
            ++$head;
        }

        $tail = 0;
        while ($tail < ($limit - $head) && $old[strlen($old) - 1 - $tail] === $new[strlen($new) - 1 - $tail]) {
            ++$tail;
        }

        return [$head, strlen($old) - $tail, substr($new, $head, strlen($new) - $head - $tail)];
    }

    private function offsetNear(int $index): int
    {
        for ($i = $index; $i >= 0; --$i) {
            if (isset($this->tokens[$i]->offset)) {
                return $this->tokens[$i]->offset;
            }
        }

        return 0;
    }

    /** @param list<int> $skipped */
    protected function sibling(int $index, int $direction, array $skipped): ?int
    {
        for ($i = $index + $direction; isset($this->tokens[$i]); $i += $direction) {
            $token = $this->tokens[$i];
            if ('' !== $token->text && !in_array($token->id, $skipped, true)) {
                return $i;
            }
        }

        return null;
    }

    /**
     * PHP's tokens, with qualified names split into their parts as
     * PHP-CS-Fixer has them.
     *
     * @return list<Token>
     */
    protected function tokenize(string $code): array
    {
        try {
            $phpTokens = \PhpToken::tokenize($code, \TOKEN_PARSE);
        } catch (\CompileError) {
            $phpTokens = \PhpToken::tokenize($code);
        }

        $tokens = [];
        for ($i = 0, $count = count($phpTokens); $i < $count; ++$i) {
            $phpToken = $phpTokens[$i];
            unset($phpTokens[$i]);
            if (!in_array($phpToken->id, [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE], true)) {
                $tokens[] = new Token($phpToken->id, $phpToken->text, $phpToken->pos);

                continue;
            }

            array_push($tokens, ...self::nameParts($phpToken));
        }

        return $tokens;
    }

    /**
     * @param int $first the kind of the first part, if it is no separator
     *
     * @return list<Token> the parts and separators of a namespaced name
     */
    final protected static function nameParts(\PhpToken $name, int $first = T_STRING): array
    {
        $tokens = [];
        $offset = $name->pos;
        foreach (preg_split('~(\\\\)~', $name->text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $i => $part) {
            $id = match (true) {
                '\\' === $part => T_NS_SEPARATOR,
                0 === $i => $first,
                default => T_STRING,
            };
            $tokens[] = new Token($id, $part, $offset);
            $offset += strlen($part);
        }

        return $tokens;
    }

    protected function assignRoles(): void
    {
        /** @var list<string> $open the roles of the brackets still open */
        $open = [];
        foreach ($this->tokens as $index => $token) {
            if ($this->isBlockStart($index)) {
                $previous = $this->previous($index);
                $token->role = match ($token->id) {
                    ord('{') => match (true) {
                        $this->is($previous, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, '$') => 'dynamic',
                        $this->is($previous, T_NS_SEPARATOR) => 'group',
                        $this->opensHooks($index) => 'hook',
                        default => '',
                    },
                    T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES => 'dynamic',
                    ord('[') => $this->isOffset($previous) ? '' : 'array',
                    ord('(') => $this->parenthesisRole($index, $previous),
                    default => '',
                };
                $open[] = $token->role;
            } elseif ($this->isBlockEnd($index)) {
                $token->role = (string) array_pop($open);
            } elseif (':' === $token->text && $token->id === ord(':')) {
                $token->role = $this->isTypeOrNameColon($index) ? 'type' : '';
            }
        }
    }

    /**
     * Whether the `{` holds property hooks. Unlike PHP-CS-Fixer, this also
     * sees a first hook that returns by reference or is final.
     */
    private function opensHooks(int $index): bool
    {
        $name = $this->next($index);
        while ($this->is($name, T_ATTRIBUTE, T_FINAL, '&')) {
            $name = $this->next($this->is($name, T_ATTRIBUTE) ? $this->blockEnd((int) $name) : (int) $name);
        }

        if (null === $name || !in_array(strtolower($this->tokens[$name]->text), ['get', 'set'], true)) {
            return false;
        }

        $after = $this->next($name);
        if (null !== $after && $this->is($after, '(')) {
            return $this->is($this->next($this->blockEnd($after)), '{', T_DOUBLE_ARROW);
        }

        return $this->is($after, '{', ';', T_DOUBLE_ARROW);
    }

    /** Whether a `[` after this token reads an offset, rather than starting an array. */
    private function isOffset(?int $previous): bool
    {
        if (null === $previous) {
            return false;
        }

        if ($this->is($previous, ')')) {
            // `if ($a) [$b] = c();` starts an array.
            return 'condition' !== $this->tokens[$previous]->role;
        }

        if ($this->is($previous, '}')) {
            return false;
        }

        return (
            'dynamic' === $this->tokens[$previous]->role
                || $this->is($previous, T_VARIABLE, T_STRING, T_STRING_VARNAME, T_CONSTANT_ENCAPSED_STRING, ']', '"')
                || 'array' === $this->tokens[$previous]->role
                && ']' === $this->tokens[$previous]->text
        );
    }

    private function parenthesisRole(int $index, ?int $previous): string
    {
        // `(new A())->b()`, whose parentheses are no ordinary ones.
        if (
            $this->is($this->next($index), T_NEW)
            && null !== $previous
            && !in_array($this->tokens[$previous]->text, [')', ']'], true)
            && !$this->is($previous, T_ARRAY, T_CLASS, T_ELSEIF, T_FOR, T_FOREACH, T_IF, T_STATIC, T_STRING, T_SWITCH, T_VARIABLE, T_WHILE)
        ) {
            return 'instantiation';
        }

        if ($this->is($previous, T_IF, T_ELSEIF, T_WHILE, T_FOR, T_FOREACH)) {
            return 'condition';
        }

        if ($this->is($previous, T_FUNCTION, T_FN, T_USE)) {
            return 'parameters';
        }

        $before = null === $previous ? null : $this->previous($previous);
        // `function name(`, `function &name(` and `function &(`.
        if ($this->is($previous, '&') && $this->is($before, T_FUNCTION, T_FN)) {
            return 'parameters';
        }

        if ($this->is($previous, T_STRING) && $this->is($before, '&')) {
            $before = $this->previous((int) $before);
        }

        return $this->is($previous, T_STRING) && $this->is($before, T_FUNCTION) ? 'parameters' : '';
    }

    /** A colon before a return type or after the name of a named argument. */
    private function isTypeOrNameColon(int $index): bool
    {
        $previous = $this->previous($index);
        if (null === $previous) {
            return false;
        }

        if (')' === $this->tokens[$previous]->text && 'parameters' === $this->tokens[$previous]->role) {
            return true;
        }

        return $this->is($previous, T_STRING) && $this->is($this->previous($previous), '(', ',');
    }
}
