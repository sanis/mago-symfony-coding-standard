<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Sanis\MagoSymfony\Rule\HeaderCommentRule;

/**
 * PHP-CS-Fixer rewrites the header after PHPDoc cleanup in the same run.
 * Mago repeats individual fixes, so the two rules would undo each other.
 */
final class PreserveHeader implements Rule
{
    public function __construct(
        private readonly Rule $rule,
        private readonly HeaderCommentRule $header,
    ) {
    }

    public function getDefinition(): RuleDefinition
    {
        return $this->rule->getDefinition();
    }

    public function lint(LintContext $context): void
    {
        $header = $this->header->headerIn($context->file);
        if (null === $header) {
            $this->rule->lint($context);

            return;
        }

        $inner = new LintContext($context->file, $context->node, $context->cancellation);
        $this->rule->lint($inner);
        foreach ($inner->issues as $issue) {
            foreach ($issue->edits as $edit) {
                if (!$header->contains($edit->span)) {
                    continue;
                }

                $before = $context->file->getText($edit->span);
                $after = $edit->newText;
                if ($edit->span->end === $header->end) {
                    $before = rtrim($before, " \t");
                    $after = rtrim($after, " \t");
                }

                if ($before !== $after) {
                    continue 2;
                }
            }

            $context->report($issue);
        }
    }
}
