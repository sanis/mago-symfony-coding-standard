<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\OptInRuleInterface;

/**
 * A rule that rewrites tokens, as PHP-CS-Fixer does, and takes from Mago's
 * syntax tree where an expression or a function starts and ends.
 */
abstract class AbstractTokenRule implements Rule
{
    final public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'symfony/'.$this->fixerName(),
            name: $this->name(),
            description: $this->message(),
            defaultLevel: Level::Warning,
            defaultEnabled: !$this instanceof OptInRuleInterface,
            targets: [NodeKind::Program],
        );
    }

    final public function lint(LintContext $context): void
    {
        $tokens = CurrentFile::tokens($context->file->contents);
        foreach ($this->fixes($tokens, $context->file) as $index => $rewrite) {
            $context->cancellation->throwIfCancelled();

            $token = $tokens->all[$index];
            $issue = Issue::new($this->message(), new Span($token->pos, $token->pos + strlen($token->text)));
            foreach ($rewrite->edits($context->file) as $edit) {
                $issue = $issue->withEdit($edit->withSafety($this->safety()));
            }

            $context->report($issue);
        }
    }

    /** The PHP-CS-Fixer rule this one ports; the issue code is `symfony/` plus this. */
    abstract protected function fixerName(): string;

    abstract protected function name(): string;

    abstract protected function message(): string;

    /** @return iterable<int, Rewrite> the changes of one issue, none to only report it, by the token to report on */
    abstract protected function fixes(Tokens $tokens, SourceFile $file): iterable;

    /** `PotentiallyUnsafe` for a rule PHP-CS-Fixer calls risky. */
    protected function safety(): Safety
    {
        return Safety::Safe;
    }

    /**
     * The token before, not counting whitespace and comments. Unlike
     * {@see Tokens::previous()}, and as PHP-CS-Fixer, this stops at an open tag.
     */
    final protected static function before(Tokens $tokens, int $index): ?int
    {
        for ($i = $index - 1; $i >= 0; --$i) {
            if (!$tokens->is($i, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT)) {
                return $i;
            }
        }

        return null;
    }
}
