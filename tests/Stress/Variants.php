<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Stress;

/**
 * Mechanical rewrites of one snippet that move tokens around without asking
 * what they mean: comments and spacing between them, what stands around and
 * in an expression, the scope, the imports and the docblocks.
 */
final class Variants
{
    private const OPERANDS = ['-1', '$a->b()', '"a{$b}c"', '$a ?: $b', '$a = 1', 'fn () => 1', 'match ($a) { default => 1 }', 'f(...$b)', "<<<E\n{\$a}\nE\n"];

    private const NEIGHBOURS = ["'a'.%s", '-%s', '!%s', '%s ** 2', '%s === 1', '%s->b', '&%s', 'f(a: %s)'];

    private const STATEMENTS = ['class D {}', '$f = function () { return; };', 'switch ($b) { case 1: break; }', 'if ($b): else: endif;', '?>x<?php '];

    /** The body of a file, moved into another scope. */
    private const SCOPES = [
        'namespace' => "namespace N;\n\n%s",
        'braced-namespace' => "namespace N {\n%s\n}\n\nnamespace {\n}",
        'method' => "final class C\n{\n    public function f(): self\n    {\n%s\n    }\n}",
        'anonymous-class' => "\$o = new class(function () {}) extends B {\n    public function f(): void\n    {\n%s\n    }\n};",
        'closure' => "\$f = function (?A \$a) use (\$b): ?\\A\\B {\n%s\n};",
        'if-alternative' => "if (\$a):\n%s\nendif;",
        'closing-tag' => '%s ?>',
    ];

    /** @var array<string, bool> */
    private static array $glued = [];

    /**
     * @param string $changed what PHP-CS-Fixer makes of the code, which says where to look
     *
     * @return array<string, string> by `family#number`, only those that parse
     */
    public function of(string $code, string $changed): array
    {
        $tokens = \PhpToken::tokenize($code);
        [$from, $to] = $this->region($tokens, \PhpToken::tokenize($changed));
        $variants = [];
        $add = static function (string $family, string $variant) use (&$variants, $code): void {
            if ($variant !== $code) {
                $variants[$family.'#'.count($variants)] = $variant;
            }
        };

        $gaps = $this->gaps($tokens, $from, $to);
        $spread = $tokens;
        foreach (array_reverse($gaps) as $gap) {
            array_splice($spread, $gap, 0, [new \PhpToken(\T_WHITESPACE, "\n")]);
        }

        foreach (array_slice($gaps, 0, 16) as $number => $gap) {
            $add('comment', $this->insert($tokens, $gap, '/* c */'));
            if (0 === ($number % 3)) {
                $add('line-comment', $this->insert($tokens, $gap, "// c\n"));
                $add('doc-comment', $this->insert($tokens, $gap, '/** c */'));
            }
        }

        $add('compact', $this->compact($tokens));
        $add('spread', $this->join($spread));
        $add('crlf', str_replace("\n", "\r\n", str_replace("\r\n", "\n", $code)));
        $this->operands($tokens, $gaps, $add);
        $this->statements($tokens, $gaps, $add);
        $this->neighbours($tokens, $from, $to, $add);
        $this->scopes($code, $add);
        $this->imports($code, $add);
        $this->docBlocks($tokens, $add);

        return array_filter($variants, self::parses(...));
    }

    /**
     * Rewrites of a whole file of real code.
     *
     * @return array<string, string> by family
     */
    public function ofFile(string $code): array
    {
        $tokens = \PhpToken::tokenize($code);
        $commented = $spread = $tokens;
        foreach (array_reverse($this->gaps($tokens, 0, count($tokens) - 1), true) as $number => $gap) {
            array_splice($spread, $gap, 0, [new \PhpToken(\T_WHITESPACE, "\n")]);
            // Far enough apart that most statements have none, and the rules still see them.
            if (0 === ($number % 29)) {
                array_splice($commented, $gap, 0, [new \PhpToken(\T_COMMENT, '/* c */')]);
            }
        }

        return array_filter(
            [
                'compact' => $this->compact($tokens),
                'spread' => $this->join($spread),
                'comments' => $this->join($commented),
            ],
            self::parses(...),
        );
    }

    private static function parses(string $code): bool
    {
        try {
            \PhpToken::tokenize($code, \TOKEN_PARSE);

            return true;
        } catch (\CompileError) {
            return false;
        }
    }

    /**
     * The tokens between what stays the same at both ends, a little more on each side.
     *
     * @param array<int, \PhpToken> $before
     * @param array<int, \PhpToken> $after
     *
     * @return array{int, int}
     */
    private function region(array $before, array $after): array
    {
        $significant = static fn (array $tokens): array => array_filter($tokens, static fn (\PhpToken $token): bool => !$token->is(\T_WHITESPACE));
        $left = $significant($before);
        $right = $significant($after);
        $keys = array_keys($left);
        $left = array_values($left);
        $right = array_values($right);
        $start = 0;
        while (isset($left[$start], $right[$start]) && $left[$start]->text === $right[$start]->text) {
            ++$start;
        }

        $end = 0;
        while ($end < (count($left) - $start) && $end < (count($right) - $start) && $left[count($left) - 1 - $end]->text === $right[count($right) - 1 - $end]->text) {
            ++$end;
        }

        if ($start === count($left) && $start === count($right)) {
            return [0, count($before) - 1];
        }

        return [
            $keys[max(0, $start - 3)] ?? 0,
            $keys[min(count($keys) - 1, max($start, count($left) - $end) + 2)] ?? (count($before) - 1),
        ];
    }

    /**
     * Where something may be put between two tokens, outside strings.
     *
     * @param array<int, \PhpToken> $tokens
     *
     * @return list<int> the index of the token after each gap
     */
    private function gaps(array $tokens, int $from, int $to): array
    {
        $gaps = [];
        $string = false;
        foreach ($tokens as $index => $token) {
            $closes = $token->is(\T_END_HEREDOC) || ('"' === $token->text && $string);
            if (!$string && $index > max(0, $from - 1) && $index <= ($to + 1) && !$token->is([\T_WHITESPACE, \T_INLINE_HTML]) && !$tokens[$index - 1]->is([\T_INLINE_HTML, \T_CLOSE_TAG])) {
                $gaps[] = $index;
            }

            if ($closes) {
                $string = false;
            } elseif ('"' === $token->text || $token->is(\T_START_HEREDOC)) {
                $string = true;
            }
        }

        return $gaps;
    }

    /** @param array<int, \PhpToken> $tokens */
    private function join(array $tokens): string
    {
        return implode('', array_map(static fn (\PhpToken $token): string => $token->text, $tokens));
    }

    /** @param array<int, \PhpToken> $tokens */
    private function insert(array $tokens, int $at, string $text): string
    {
        array_splice($tokens, $at, 0, [new \PhpToken(\T_COMMENT, $text)]);

        return $this->join($tokens);
    }

    /**
     * Without any space that does not keep two tokens apart.
     *
     * @param array<int, \PhpToken> $tokens
     */
    private function compact(array $tokens): string
    {
        $code = '';
        foreach ($tokens as $index => $token) {
            if (!$token->is(\T_WHITESPACE)) {
                $code .= $token->text;

                continue;
            }

            $previous = $tokens[$index - 1] ?? null;
            $next = $tokens[$index + 1] ?? null;
            if (null !== $previous && null !== $next && ($previous->is([\T_COMMENT, \T_DOC_COMMENT, \T_OPEN_TAG, \T_END_HEREDOC]) || $this->glue($previous->text, $next->text))) {
                $code .= $previous->is(\T_OPEN_TAG) ? '' : (str_contains($token->text, "\n") ? "\n" : ' ');
            }
        }

        return $code;
    }

    /** Whether two tokens read differently without a space between them. */
    private function glue(string $left, string $right): bool
    {
        return self::$glued[$left.' '.$right] ??= array_map(
            static fn (\PhpToken $token): string => $token->text,
            array_values(array_filter(\PhpToken::tokenize('<?php '.$left.$right), static fn (\PhpToken $token): bool => !$token->is([\T_OPEN_TAG, \T_WHITESPACE]))),
        ) !== [$left, $right];
    }

    /**
     * @param array<int, \PhpToken>          $tokens
     * @param list<int>                      $gaps
     * @param \Closure(string, string): void $add
     */
    private function operands(array $tokens, array $gaps, \Closure $add): void
    {
        $operands = array_values(array_filter($gaps, static fn (int $index): bool => $tokens[$index]->is([\T_VARIABLE, \T_LNUMBER, \T_DNUMBER, \T_CONSTANT_ENCAPSED_STRING])));
        if ([] === $operands) {
            return;
        }

        // The first and the last: usually the first argument, and what ends the expression.
        foreach (array_unique([$operands[0], $operands[count($operands) - 1]]) as $index) {
            foreach (self::OPERANDS as $operand) {
                $replaced = $tokens;
                $replaced[$index] = new \PhpToken(\T_STRING, $operand);
                $add('operand', $this->join($replaced));
            }
        }
    }

    /**
     * Statements before the first and the last statement of the region.
     *
     * @param array<int, \PhpToken>          $tokens
     * @param list<int>                      $gaps
     * @param \Closure(string, string): void $add
     */
    private function statements(array $tokens, array $gaps, \Closure $add): void
    {
        $places = array_values(array_filter($gaps, static function (int $index) use ($tokens): bool {
            for ($previous = $index - 1; $previous > 0 && $tokens[$previous]->is([\T_WHITESPACE, \T_COMMENT, \T_DOC_COMMENT]); --$previous) {
            }

            return $tokens[$previous]->is([';', '{', '}', ':', \T_OPEN_TAG]);
        }));
        if ([] === $places) {
            return;
        }

        foreach (array_unique([$places[0], $places[count($places) - 1]]) as $index) {
            foreach (self::STATEMENTS as $statement) {
                $add('statement', $this->insert($tokens, $index, $statement."\n"));
            }
        }
    }

    /**
     * Around the first call of the region.
     *
     * @param array<int, \PhpToken>          $tokens
     * @param \Closure(string, string): void $add
     */
    private function neighbours(array $tokens, int $from, int $to, \Closure $add): void
    {
        $call = $this->call($tokens, $from, $to);
        if (null === $call) {
            return;
        }

        [$start, $end] = $call;
        $expression = $this->join(array_slice($tokens, $start, $end - $start + 1));
        foreach (self::NEIGHBOURS as $neighbour) {
            $add('neighbour', $this->join(array_slice($tokens, 0, $start)).sprintf($neighbour, $expression).$this->join(array_slice($tokens, $end + 1)));
        }
    }

    /**
     * The first call of a function by its name in the region.
     *
     * @param array<int, \PhpToken> $tokens
     *
     * @return array{int, int}|null its name and its closing bracket
     */
    private function call(array $tokens, int $from, int $to): ?array
    {
        for ($index = $from, $count = count($tokens); $index <= $to && $index < $count; ++$index) {
            if (!$tokens[$index]->is([\T_STRING, \T_NAME_FULLY_QUALIFIED]) || '(' !== ($tokens[$index + 1]->text ?? '')) {
                continue;
            }

            for ($end = $index + 1, $depth = 0; $end < $count; ++$end) {
                $depth += (int) ('(' === $tokens[$end]->text) - (int) (')' === $tokens[$end]->text);
                if (0 === $depth) {
                    return [$index, $end];
                }
            }
        }

        return null;
    }

    /** @param \Closure(string, string): void $add */
    private function scopes(string $code, \Closure $add): void
    {
        if (1 !== preg_match('~^<\?php\s~', $code) || 1 === preg_match('~\?>|^\s*(namespace|declare)\b~m', $code)) {
            return;
        }

        $body = trim(substr($code, 5), "\n");
        foreach (self::SCOPES as $family => $scope) {
            // Imports and constants of a file cannot move into a block.
            if (str_contains($family, 'namespace') || 1 !== preg_match('~^(use|const) ~m', $code)) {
                $add($family, "<?php\n\n".sprintf($scope, $body)."\n");
            }
        }
    }

    /**
     * The first import with company, and the class it imports in the places
     * that decide whether it is used.
     *
     * @param \Closure(string, string): void $add
     */
    private function imports(string $code, \Closure $add): void
    {
        if (1 !== preg_match('~^use \\\\?([\w\\\\]+?)(?: as (\w+))?;~m', $code, $match)) {
            return;
        }

        [$use, $full] = $match;
        $parts = explode('\\', $full);
        $name = $match[2] ?? end($parts);
        $replace = static fn (string $by): string => substr_replace($code, $by, (int) strpos($code, $use), strlen($use));
        $add('import-comment', $replace('/* c */ '.$use.' // c'));
        $add('import-group', $replace($use."\nuse Zz\\{Bb, Aa as Cc, function dd};"));
        $add('import-list', $replace('use Zz\\Bb, Zz\\Aa;'."\n".$use));
        $add('import-unused', $replace($use."\nuse Zz\\Unused;\nuse function Zz\\unused;\nuse const Zz\\UNUSED;"));
        $add('import-same-name', $replace($use."\nuse function Zz\\$name;"));
        $add('type-positions', rtrim($code)."\n\n\$f = function (?$name \$a, int|\\$full \$b) use (\$c): ?$name {};\ntry {\n} catch ($name \$e) {\n}\n");
        $add('doc-names', rtrim($code)."\n\n/**\n * As {@see $name} does.\n *\n * @see \\$full::f()\n * @param $name|null \$a\n * @return list<\\$full>\n */\nfunction z(\$a) {}\n");
    }

    /**
     * Every docblock in other layouts.
     *
     * @param array<int, \PhpToken>          $tokens
     * @param \Closure(string, string): void $add
     */
    private function docBlocks(array $tokens, \Closure $add): void
    {
        $docs = array_filter($tokens, static fn (\PhpToken $token): bool => $token->is(\T_DOC_COMMENT));
        if ([] === $docs) {
            return;
        }

        $lines = static fn (string $doc): array => array_values(array_filter(array_map(
            static fn (string $line): string => trim((string) preg_replace('~^\s*(/\*\*|\*(?!/))|\*/\s*$~', '', $line)),
            explode("\n", $doc),
        )));
        $layouts = [
            'doc-one-line' => static fn (array $text): string => '/** '.implode(' ', $text).' */',
            'doc-blank-lines' => static fn (array $text): string => "/**\n *\n * ".implode("\n *\n * ", $text)."\n *\n */",
            'doc-no-asterisk' => static fn (array $text): string => "/**\n   ".implode("\n   ", $text)."\n */",
            'doc-tight-end' => static fn (array $text): string => '/** '.implode("\n * ", $text).'*/',
            'doc-repeated' => static fn (array $text): string => "/**\n * ".implode("\n * ", [...$text, ...$text])."\n */",
        ];
        foreach ($layouts as $family => $layout) {
            $changed = $tokens;
            foreach ($docs as $index => $doc) {
                $changed[$index] = new \PhpToken(\T_DOC_COMMENT, $layout($lines($doc->text)));
            }

            $add($family, $this->join($changed));
        }
    }
}
