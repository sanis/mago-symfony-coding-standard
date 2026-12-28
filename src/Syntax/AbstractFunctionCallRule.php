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
use Sanis\MagoSymfony\OptInRuleInterface;

/**
 * A rule that rewrites calls of global functions.
 *
 * A call is reported only when the rule can fix it, as one issue of its own or,
 * in a nest of calls, one with the calls around it. Most fixes change the name of
 * the function, so that two of them never rewrite one call in the same pass. A
 * fix that keeps the name may apply together with another rule's where their
 * edits do not overlap. `mago lint --fix` has to be repeated until nothing
 * changes.
 */
abstract class AbstractFunctionCallRule implements Rule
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
        $calls = GlobalFunctionCalls::of($context->file->contents);

        foreach ($this->fixes($calls) as $name => $rewrite) {
            $context->cancellation->throwIfCancelled();

            $edits = $rewrite->edits();
            if ([] === $edits) {
                continue;
            }

            $token = $calls->tokens->all[$name];
            $issue = Issue::new($this->message(), new Span($token->pos, $token->pos + strlen($token->text)));
            foreach ($edits as $edit) {
                $issue = $issue->withEdit($edit->withSafety($this->safety()));
            }

            $context->report($issue);
        }
    }

    /** The PHP-CS-Fixer rule this one ports; the issue code is `symfony/` plus this. */
    abstract protected function fixerName(): string;

    abstract protected function name(): string;

    abstract protected function message(): string;

    /** @return iterable<int, Rewrite> the changes, by the name token of the call */
    abstract protected function fixes(GlobalFunctionCalls $calls): iterable;

    /** PHP-CS-Fixer calls a rule risky when a function of the same name changes what the fix does. */
    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    /**
     * The token before, not counting whitespace and comments. Unlike
     * {@see Tokens::previous()} this stops at an open tag; the start of the file
     * is null.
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

    /** Whether a token is between the parentheses of a `for`, where `;` ends no statement. */
    final protected static function inForHeader(Tokens $tokens, int $index): bool
    {
        for ($i = 0; $i < $index; ++$i) {
            if ($tokens->is($i, T_FOR) && $index < (int) $tokens->blockEnd((int) $tokens->next($i))) {
                return true;
            }
        }

        return false;
    }
}
