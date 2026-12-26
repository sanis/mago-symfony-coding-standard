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

    final public function lint(LintContext $context): void
    {
        $code = $context->file->contents;
        $tokens = new Tokens($code);
        foreach ($this->edits($tokens) as $index => [$start, $end, $replacement]) {
            $context->cancellation->throwIfCancelled();

            if (substr($code, $start, $end - $start) === $replacement) {
                continue;
            }

            $token = $tokens->all[$index];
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
        $glues = preg_match($word.'\\z/', $before) === 1 && preg_match('/^[\w$\x80-\xff\\\\]/', $after) === 1;

        return [$token->pos, $token->pos + strlen($token->text), $glues ? ' ' : ''];
    }
}
