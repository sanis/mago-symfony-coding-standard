<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\OptInRuleInterface;

/**
 * A rule for a requirement of Symfony's coding standard page that PHP-CS-Fixer
 * has no fixer for. It reports and changes nothing.
 *
 * It sees one file, so where the file does not show enough to be sure, it says
 * nothing.
 */
abstract class AbstractReportRule implements Rule
{
    final public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'symfony/'.$this->code(),
            name: $this->name(),
            description: $this->description(),
            defaultLevel: Level::Warning,
            defaultEnabled: !$this instanceof OptInRuleInterface,
            targets: [NodeKind::Program],
        );
    }

    final public function lint(LintContext $context): void
    {
        foreach ($this->reports($context->file) as [$span, $message]) {
            $context->cancellation->throwIfCancelled();
            $context->report(Issue::new($message, $span));
        }
    }

    /** The issue code is `symfony/` plus this. */
    abstract protected function code(): string;

    abstract protected function name(): string;

    abstract protected function description(): string;

    /** @return iterable<array{Span, string}> where each issue is, and what it says */
    abstract protected function reports(SourceFile $file): iterable;

    final protected static function span(Tokens $tokens, int $index): Span
    {
        $token = $tokens->all[$index];

        return new Span($token->pos, $token->pos + strlen($token->text));
    }
}
