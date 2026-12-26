<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;

/** A rule that looks at one file at a time and only reports. */
abstract class AbstractApplicationRule implements Rule
{
    final public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'symfony-app/'.$this->code(),
            name: $this->name(),
            description: $this->message(),
            defaultLevel: Level::Warning,
            defaultEnabled: true,
            targets: [NodeKind::Program],
        );
    }

    /** The issue code after `symfony-app/`. */
    abstract protected function code(): string;

    abstract protected function name(): string;

    abstract protected function message(): string;

    protected function report(LintContext $context, Span $span): void
    {
        $context->report(Issue::new($this->message(), $span));
    }
}
