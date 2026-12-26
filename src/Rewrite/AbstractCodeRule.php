<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rewrite;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;

/**
 * A rule that ports a PHP-CS-Fixer fixer working token by token.
 *
 * Each change is one issue with all the edits it takes, so Mago applies all of
 * them or none. Fixes of different rules that overlap wait for another run of
 * `mago lint --fix`.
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
        $source = $context->file->contents;
        $context->cancellation->throwIfCancelled();

        // As PHP-CS-Fixer, leave a file that does not parse alone: the ports
        // expect whole statements, and could loop on half of one.
        if (!Code::parses($source)) {
            return;
        }

        try {
            $code = new Code($source);
            $this->apply($code);
        } catch (Unfixable) {
            return;
        }

        $groups = $code->groups();
        // A last line of defence: no fix may turn a file that parses into one that does not.
        if ([] === $groups || !Code::parses($code->text())) {
            return;
        }

        foreach ($groups as $group) {
            $issue = Issue::new($this->message(), new Span($group['offset'], $group['offset']));
            foreach ($group['edits'] as [$start, $end, $text]) {
                $issue = $issue->withEdit(TextEdit::replace(new Span($start, $end), $text));
            }

            $context->report($issue);
        }
    }

    /** The PHP-CS-Fixer rule this one ports; the issue code is `symfony/` plus this. */
    abstract protected function fixerName(): string;

    abstract protected function name(): string;

    abstract protected function message(): string;

    /** Changes the tokens as the fixer would, starting each change with {@see Code::change()}. */
    abstract protected function apply(Code $code): void;
}
