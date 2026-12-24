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
 * A rule that rewrites docblocks one at a time.
 *
 * Each changed docblock is one issue whose fix replaces the whole comment. Mago
 * skips a fix that overlaps one already applied, so when several rules change
 * the same docblock, `mago lint --fix` has to be repeated until nothing changes.
 */
abstract class AbstractDocBlockRule implements Rule
{
    final public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'symfony/' . $this->fixerName(),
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
        $state = $this->prepare($tokens);

        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_DOC_COMMENT)) {
                continue;
            }

            $context->cancellation->throwIfCancelled();

            $fixed = $this->fix($token->text, $index, $tokens, $state);
            if ($fixed === $token->text) {
                continue;
            }

            $span = new Span($token->pos, $token->pos + strlen($token->text));
            $context->report(
                Issue::new($this->message(), $span)->withEdit(TextEdit::replace($span, $fixed)),
            );
        }
    }

    /** The PHP-CS-Fixer rule this one ports; the issue code is `symfony/` plus this. */
    abstract protected function fixerName(): string;

    abstract protected function name(): string;

    abstract protected function message(): string;

    /** Gathers what {@see fix()} needs to know about the whole file. */
    protected function prepare(Tokens $tokens): mixed
    {
        return null;
    }

    /**
     * Returns the docblock as it should be.
     *
     * @param int $index the position of the docblock token
     */
    abstract protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string;
}
