<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * A rule about docblocks that reports an issue on one token, with a fix that may
 * reach the code around it, such as the whitespace next to a comment.
 */
abstract class AbstractEditRule implements Rule
{
    final public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'symfony/'.$this->fixerName(),
            name: $this->name(),
            description: $this->message(),
            defaultLevel: Level::Warning,
            defaultEnabled: true,
            targets: [NodeKind::Program],
        );
    }

    public function lint(LintContext $context): void
    {
        $code = $context->file->contents;
        $tokens = CurrentFile::tokens($code);
        foreach ($this->edits($tokens) as $index => [$start, $end, $replacement]) {
            $context->cancellation->throwIfCancelled();

            if (substr($code, $start, $end - $start) === $replacement) {
                continue;
            }

            $token = $tokens->all[$index];
            // Leave complete deletions and their whitespace to the rule that planned them.
            if ('' !== $replacement && $token->is(T_DOC_COMMENT) && $start === $token->pos && $end === $start + strlen($token->text)) {
                [$start, $end, $replacement] = EmptyDocBlock::cleanup($context->file, $tokens, $index, $replacement);
            }

            $issue = Issue::new($this->message(), new Span($token->pos, $token->pos + strlen($token->text)));
            foreach ($this->textEdits($token, $start, $end, $replacement) as $edit) {
                $issue = $issue->withEdit($edit);
            }

            $context->report($issue);
        }
    }

    /** The PHP-CS-Fixer rule this one ports; the issue code is `symfony/` plus this. */
    abstract protected function fixerName(): string;

    abstract protected function name(): string;

    abstract protected function message(): string;

    /**
     * @return iterable<int, array{int, int, string}> by the index of the token to report on, the
     *                                                start and end offset to replace, and with
     *                                                what; one that changes nothing is not reported
     */
    abstract protected function edits(Tokens $tokens): iterable;

    /**
     * The edits of a fix that replaces `$start` to `$end` with `$replacement`.
     *
     * @return list<TextEdit>
     */
    protected function textEdits(\PhpToken $token, int $start, int $end, string $replacement): array
    {
        return [TextEdit::replace(new Span($start, $end), $replacement)];
    }

    /**
     * Removes a comment and nothing else, except that two words it separated
     * stay apart, which PHP-CS-Fixer does not see to.
     *
     * @return array{int, int, string}
     */
    final protected function removal(Tokens $tokens, int $index): array
    {
        $token = $tokens->all[$index];
        $before = $tokens->all[$index - 1]->text ?? '';
        $after = $tokens->all[$index + 1]->text ?? '';
        $word = '/[\w\x80-\xff]';
        $glues = 1 === preg_match($word.'\\z/', $before) && 1 === preg_match('/^[\w$\x80-\xff\\\\]/', $after);

        return [$token->pos, $token->pos + strlen($token->text), $glues ? ' ' : ''];
    }

    /**
     * Widens the removal of a docblock that has no whitespace on either side to
     * the tokens against it, so that no other fix changes them in the same pass.
     *
     * @return array{int, int, string}
     */
    final protected function withNeighbours(Tokens $tokens, int $index, int $start, int $end, string $replacement): array
    {
        $before = $tokens->all[$index - 1] ?? null;
        $after = $tokens->all[$index + 1] ?? null;
        if (null === $before || null === $after || !self::touches($before) || !self::touches($after)) {
            return [$start, $end, $replacement];
        }

        if (!$before->is([T_COMMENT, T_DOC_COMMENT])) {
            $start = $before->pos;
            $replacement = $before->text.$replacement;
        }

        if (!$after->is([T_COMMENT, T_DOC_COMMENT])) {
            $end += strlen($after->text);
            $replacement .= $after->text;
        }

        return [$start, $end, $replacement];
    }

    private static function touches(\PhpToken $token): bool
    {
        return !$token->is([T_WHITESPACE, T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO]);
    }
}
