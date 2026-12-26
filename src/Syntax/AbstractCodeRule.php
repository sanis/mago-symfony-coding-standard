<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;

/**
 * A rule that ports a PHP-CS-Fixer fixer of code.
 *
 * Each change is one issue that holds all its edits, so that Mago applies a
 * change whole or not at all.
 */
abstract class AbstractCodeRule implements Rule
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
        $tokens = new Tokens($context->file->contents);
        foreach ($this->changes($tokens, $context) as [$index, $edits]) {
            $context->cancellation->throwIfCancelled();

            $token = $tokens->all[$index];
            $issue = Issue::new($this->message(), new Span($token->pos, $token->pos + strlen($token->text)));
            foreach ($edits as [$first, $last, $text]) {
                $start = $tokens->all[$first]->pos;
                $end = $tokens->all[$last]->pos + strlen($tokens->all[$last]->text);
                $issue = $issue->withEdit(
                    TextEdit::replace(new Span($start, $end), $text)
                        ->withSafety($this->isRisky() ? Safety::PotentiallyUnsafe : Safety::Safe),
                );
            }

            $context->report($issue);
        }
    }

    /** The PHP-CS-Fixer rule this one ports; the issue code is `symfony/` plus this. */
    abstract protected function fixerName(): string;

    abstract protected function name(): string;

    abstract protected function message(): string;

    /** Whether PHP-CS-Fixer calls the fixer risky, so that a plain `--fix` skips it. */
    protected function isRisky(): bool
    {
        return false;
    }

    /**
     * @return iterable<array{int, non-empty-list<array{int, int, string}>}> the token to report on, and the
     *                                                                       edits: the first and last token
     *                                                                       to replace, and with what
     */
    abstract protected function changes(Tokens $tokens, LintContext $context): iterable;

    /** The source of the tokens `$first` to `$last`, both included. */
    final protected function text(Tokens $tokens, int $first, int $last): string
    {
        $text = '';
        for ($i = $first; $i <= $last; ++$i) {
            $text .= $tokens->all[$i]->text;
        }

        return $text;
    }
}
