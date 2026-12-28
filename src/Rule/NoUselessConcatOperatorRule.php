<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Nodes;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `no_useless_concat_operator` with Symfony's options: two strings
 * of the same quotes joined on one line become one.
 *
 * Unlike PHP-CS-Fixer, the syntax tree says what the two operands are, so that
 * `$a + 'b'.'c'` stays, and strings are not joined where that would read a
 * variable or an escape sequence neither of them holds.
 *
 * Ported from `NoUselessConcatOperatorFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoUselessConcatOperatorRule extends AbstractTokenRule
{
    /** An escape sequence that may go on, and what it would take for its own. */
    private const CUT_ESCAPES = ['[xX][0-9a-fA-F]?' => '[0-9a-fA-F]', '[0-7]{1,2}' => '[0-7]', 'u' => '\{'];

    protected function fixerName(): string
    {
        return 'no_useless_concat_operator';
    }

    protected function name(): string
    {
        return 'No useless concat operator';
    }

    protected function message(): string
    {
        return 'Write one string instead of joining two.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = CurrentFile::nodes($tokens, $file);
        foreach ($nodes->of(NodeKind::Binary) as $node) {
            // Each chain once, from its outermost `.`.
            $parent = $nodes->parent($node);
            if (!$this->isConcat($nodes, $node) || null !== $parent && $node->id === $this->leftOfConcat($nodes, $parent)?->id) {
                continue;
            }

            [$operands, $operators] = $this->chain($nodes, $node);
            $rewrite = new Rewrite($tokens);
            $first = null;

            // From the right, as PHP-CS-Fixer: what is joined is joined again.
            $joined = $this->string($tokens, $nodes, $operands[count($operands) - 1]);
            for ($i = count($operators) - 1; $i >= 0; --$i) {
                $left = $this->string($tokens, $nodes, $operands[$i]);
                $dot = $nodes->first($operators[$i]);
                if (
                    null === $left
                    || null === $joined
                    || null === $dot
                    || $this->breaksLine($tokens, $left[1], $dot, $joined[0])
                    || null === ($code = $this->join($left[2], $joined[2]))
                ) {
                    $joined = $left;

                    continue;
                }

                [$start, $end] = $left;
                $rewrite->replace($start, $code);
                for ($j = $start + 1; $j <= $end; ++$j) {
                    $rewrite->delete($j);
                }

                foreach ([$dot - 1, $dot + 1] as $space) {
                    if ($tokens->is($space, T_WHITESPACE)) {
                        $rewrite->delete($space);
                    }
                }

                $rewrite->delete($dot);
                for ($j = $joined[0]; $j <= $joined[1]; ++$j) {
                    $rewrite->delete($j);
                }

                $first ??= $dot;
                $joined = [$start, $end, $code];
            }

            if (null !== $first) {
                yield $first => $rewrite;
            }
        }
    }

    private function isConcat(Nodes $nodes, Node $node): bool
    {
        return null !== $this->leftOfConcat($nodes, $node);
    }

    /** The left operand of a `.`, null for any other node. */
    private function leftOfConcat(Nodes $nodes, Node $node): ?Node
    {
        $binary = $nodes->binary($node);

        return null !== $binary && '.' === $binary[1] ? $binary[0] : null;
    }

    /** @return array{non-empty-list<Node>, list<Node>} the operands and the `.` between them */
    private function chain(Nodes $nodes, Node $node): array
    {
        $operands = [];
        $operators = [];
        while (null !== ($binary = $nodes->binary($node)) && '.' === $binary[1]) {
            [$left, , $right] = $binary;
            array_unshift($operands, $right);
            array_unshift($operators, $nodes->children($node)[1]);
            $node = $left;
        }

        array_unshift($operands, $node);

        return [$operands, $operators];
    }

    /**
     * @return array{int, int, string}|null the first and last token of a quoted
     *                                      string without a `b` prefix, and its code
     */
    private function string(Tokens $tokens, Nodes $nodes, Node $node): ?array
    {
        $first = $nodes->first($node);
        $last = $nodes->last($node);
        if (null === $first || null === $last || !in_array($node->kind, [NodeKind::Literal, NodeKind::CompositeString], true)) {
            return null;
        }

        $text = $tokens->all[$first]->text;
        $plain = $first === $last && $tokens->is($first, T_CONSTANT_ENCAPSED_STRING) && ('"' === $text[0] || "'" === $text[0]);

        return $plain || '"' === $text && $first < $last ? [$first, $last, $nodes->text($node)] : null;
    }

    /** As PHP-CS-Fixer, which also counts a string on the right that runs over lines. */
    private function breaksLine(Tokens $tokens, int $leftEnd, int $dot, int $rightStart): bool
    {
        for ($i = $leftEnd + 1; $i <= $rightStart; ++$i) {
            if ($i !== $dot && Preg::match('/\R/', $tokens->all[$i]->text)) {
                return true;
            }
        }

        return false;
    }

    /** The code of the string that joins two, or null where they stay apart. */
    private function join(string $left, string $right): ?string
    {
        $quote = $left[0];
        if ($right[0] !== $quote) {
            return null;
        }

        $head = substr($left, 1, -1);
        $tail = substr($right, 1, -1);
        $code = $quote.$head.$tail.$quote;
        if ("'" === $quote) {
            return $code;
        }

        // An escape sequence cut short, such as `"\x4"."1"`.
        foreach (self::CUT_ESCAPES as $escape => $rest) {
            if (1 === preg_match('/(?<!\\\\)(?:\\\\\\\\)*\\\\(?:'.$escape.')\z/', $head) && 1 === preg_match('/^'.$rest.'/', $tail)) {
                return null;
            }
        }

        $leftParts = $this->parts($left);
        $rightParts = $this->parts($right);
        // A variable at the end could take what follows for its own name or offset.
        [$holder, $other] = [] !== array_filter($leftParts, is_array(...)) ? [$left, $right] : [$right, $left];
        if ($this->endsWithVariable($holder) && !$this->maySucceedVariable($other)) {
            return null;
        }

        return $this->merged([...$leftParts, ...$rightParts]) === $this->merged($this->parts($code)) ? $code : null;
    }

    private function endsWithVariable(string $code): bool
    {
        $tokens = \PhpToken::tokenize('<?php '.$code.';');
        $count = count($tokens);

        return $count > 3 && $tokens[$count - 3]->is(T_VARIABLE);
    }

    private function maySucceedVariable(string $code): bool
    {
        return 1 === preg_match('/^(?: |-(?!>))/', substr($code, 1, -1));
    }

    /**
     * What a double-quoted string is made of: literal text, and the tokens of
     * what it interpolates, each as an array.
     *
     * @return list<string|array{string}>
     */
    private function parts(string $code): array
    {
        if (\PhpToken::tokenize('<?php '.$code.';')[1]->is(T_CONSTANT_ENCAPSED_STRING)) {
            return [substr($code, 1, -1)];
        }

        $parts = [];
        foreach (array_slice(\PhpToken::tokenize('<?php '.$code.';'), 2, -2) as $token) {
            $parts[] = $token->is(T_ENCAPSED_AND_WHITESPACE) ? $token->text : [$token->text];
        }

        return $parts;
    }

    /**
     * @param list<string|array{string}> $parts
     *
     * @return list<string|array{string}> the parts with neighbouring literal text joined
     */
    private function merged(array $parts): array
    {
        $merged = [];
        foreach ($parts as $part) {
            $last = array_key_last($merged);
            if ('' === $part) {
                continue;
            }

            if (is_string($part) && null !== $last && is_string($merged[$last])) {
                $merged[$last] .= $part;
            } else {
                $merged[] = $part;
            }
        }

        return $merged;
    }
}
