<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Span;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\OptInRuleInterface;
use Sanis\MagoSymfony\Options;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/** Ported from PHP-CS-Fixer's HeaderCommentFixer (MIT, see THIRD_PARTY_NOTICES.md). */
final class HeaderCommentRule extends AbstractTokenRule implements OptInRuleInterface
{
    private readonly string $comment;

    /** @var \WeakMap<SourceFile, Span> only for files on which Mago ran this rule */
    private readonly \WeakMap $headers;

    public function __construct(
        string $header,
        private readonly ?string $validator = null,
        string $commentType = 'comment',
        private readonly string $location = 'after_declare_strict',
        private readonly string $separate = 'both',
    ) {
        Options::validateHeader([
            'header' => $header,
            'validator' => $validator,
            'commentType' => $commentType,
            'location' => $location,
            'separate' => $separate,
        ]);
        $this->headers = new \WeakMap();
        $lines = explode("\n", str_replace("\r", '', $header));
        $body = array_map(static fn (string $line): string => rtrim(' * '.$line), $lines);
        $this->comment = ('PHPDoc' === $commentType ? '/**' : '/*')."\n".implode("\n", $body)."\n */";
    }

    /** The configured comment and the spacing below it, if already present. */
    public function headerIn(SourceFile $file): ?Span
    {
        return $this->headers[$file] ?? null;
    }

    protected function fixerName(): string
    {
        return 'header_comment';
    }

    protected function name(): string
    {
        return 'File header';
    }

    protected function message(): string
    {
        return 'Use the configured file header.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $open = $tokens->monolithicPhpOpening();
        if (null === $open) {
            return;
        }

        $newline = "\n";
        foreach ($tokens->all as $token) {
            if ($token->is([T_OPEN_TAG, T_WHITESPACE, T_CLOSE_TAG]) && preg_match('/\r?\n/', $token->text, $match)) {
                $newline = $match[0];

                break;
            }
        }

        $header = str_replace("\n", $newline, $this->comment);
        $declare = $this->strictTypesEnd($tokens, $open);
        $target = 'after_open' === $this->location ? $open : $declare;
        $places = $open === $declare ? [$open] : [$open, $declare];

        // A validated header keeps its wording even when it moves across declare.
        if (null !== $this->validator) {
            foreach ($places as $place) {
                $current = $this->current($tokens, $place, $header);
                if (null !== $current && $this->matches($tokens->all[$current]->text)) {
                    $header = $tokens->all[$current]->text;
                }
            }
        }

        $rewrite = new Rewrite($tokens);
        foreach ($places as $place) {
            $current = $this->current($tokens, $place, $header);
            $same = null !== $current && $tokens->all[$current]->text === $header;
            if ($target !== $place && !$same) {
                // A different comment at the other location belongs to the file.
                continue;
            }

            if ($same) {
                $last = $tokens->all[$tokens->is($current + 1, T_WHITESPACE) ? $current + 1 : $current];
                $this->headers[$file] = new Span($tokens->all[$current]->pos, $last->pos + strlen($last->text));
            }

            $this->write($tokens, $rewrite, $place, $current, $target === $place ? $header : null, $newline);
        }

        if ([] !== $rewrite->edits()) {
            yield $target => $rewrite;
        }
    }

    /** The semicolon of a leading strict_types declaration, or the opening tag itself. */
    private function strictTypesEnd(Tokens $tokens, int $open): int
    {
        $index = $open;
        foreach ([T_DECLARE, ord('('), T_STRING, ord('='), T_LNUMBER, ord(')'), ord(';')] as $kind) {
            $index = $tokens->next($index);
            if (null === $index || !$tokens->is($index, $kind) || T_STRING === $kind && 0 !== strcasecmp('strict_types', $tokens->all[$index]->text)) {
                return $open;
            }
        }

        return $index;
    }

    /** The first comment, except a docblock attached to the following declaration. */
    private function current(Tokens $tokens, int $place, string $header): ?int
    {
        $index = $place + ($tokens->is($place + 1, T_WHITESPACE) ? 2 : 1);
        if (!$tokens->is($index, T_COMMENT, T_DOC_COMMENT)) {
            return null;
        }

        if (!$tokens->is($index, T_DOC_COMMENT) || !$this->blankBelow()) {
            return $index;
        }

        $next = $index + 1;
        if ($tokens->is($next, T_WHITESPACE)) {
            if (!Preg::match('/^\h*\R\h*$/D', $tokens->all[$next]->text)) {
                return $index;
            }

            ++$next;
        }

        $text = $tokens->all[$index]->text;
        if ($tokens->is($next, T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM, T_FUNCTION) && $header !== $text && !$this->matches($text)) {
            return null;
        }

        return $index;
    }

    private function matches(string $comment): bool
    {
        if (null === $this->validator) {
            return false;
        }

        $lines = array_slice(explode("\n", $comment), 1, -1);
        $body = array_map(static fn (string $line): string => ' *' === $line ? '' : (str_starts_with($line, ' * ') ? substr($line, 3) : $line), $lines);

        return Preg::matchOrFail($this->validator, implode("\n", $body));
    }

    private function blankBelow(): bool
    {
        return in_array($this->separate, ['both', 'bottom'], true);
    }

    /** Replace the opening tag or semicolon through the whitespace following the header. */
    private function write(Tokens $tokens, Rewrite $rewrite, int $place, ?int $current, ?string $header, string $newline): void
    {
        $anchor = $tokens->all[$place]->text;
        $before = null !== $current && $current > $place + 1 ? $tokens->all[$place + 1]->text : '';
        $end = $current ?? $place;
        $after = $tokens->is($end + 1, T_WHITESPACE) ? $tokens->all[++$end]->text : '';
        $old = null === $current ? '' : $tokens->all[$current]->text;
        $original = $anchor.$before.$old.$after;

        if (null !== $current && $old !== $header) {
            // Removing a header consumes one line break, preferably before it.
            if (1 !== preg_match('/\R/', $before)) {
                $after = (string) preg_replace('/^\R/', '', $after);
            }

            $after = preg_replace('/\R?\h*$/', '', $before).$after;
            $before = '';
        }

        if (null !== $header) {
            if ($tokens->is($place, T_OPEN_TAG)) {
                $anchor = (string) preg_replace('/\h$/', $newline, $anchor);
            }

            $top = in_array($this->separate, ['both', 'top'], true) ? 2 : 1;
            $before .= str_repeat($newline, max(0, $top - substr_count($anchor.$before, "\n")));
            $bottom = $this->blankBelow() && null !== $tokens->next($place) ? 2 : 1;
            $missing = $bottom - substr_count($after, "\n");
            $after = $missing >= 0 ? str_repeat($newline, $missing).$after : (string) preg_replace(sprintf('/^\R{%d}/', -$missing), '', $after);
        }

        $replacement = $anchor.$before.$header.$after;
        if ($replacement !== $original) {
            $rewrite->replace($place, $replacement);
            for ($i = $place + 1; $i <= $end; ++$i) {
                $rewrite->delete($i);
            }
        }
    }
}
