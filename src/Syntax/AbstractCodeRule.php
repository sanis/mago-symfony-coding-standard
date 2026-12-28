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
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\OptInRuleInterface;
use Sanis\MagoSymfony\Rewrite\Code;
use Sanis\MagoSymfony\Rewrite\Unfixable;

/**
 * A rule that ports a PHP-CS-Fixer fixer of code.
 *
 * It implements one of two methods: {@see changes()} to read the tokens and name
 * what to replace, or {@see apply()} to change them as the fixer does.
 *
 * Each change is one issue that holds all its edits, so that Mago applies a
 * change whole or not at all. Fixes of different rules that overlap wait for
 * another run of `mago lint --fix`.
 */
abstract class AbstractCodeRule implements Rule
{
    private const MIN_ATTEMPTS = 64;

    private const PARSED_BYTES = 5_000_000;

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
        $context->cancellation->throwIfCancelled();

        $rewrites = self::class !== (new \ReflectionMethod($this, 'apply'))->class;
        $issues = $rewrites ? $this->rewritten($context->file->contents) : $this->named($context);
        $safety = $this->isRisky() ? Safety::PotentiallyUnsafe : Safety::Safe;
        foreach ($issues as [$span, $edits]) {
            $context->cancellation->throwIfCancelled();

            $issue = Issue::new($this->message(), $span);
            foreach ($edits as [$start, $end, $text]) {
                $issue = $issue->withEdit(TextEdit::replace(new Span($start, $end), $text)->withSafety($safety));
            }

            $context->report($issue);
        }
    }

    /** @return iterable<array{Span, list<array{int, int, string}>}> where each issue of {@see changes()} is, and its edits */
    private function named(LintContext $context): iterable
    {
        $tokens = CurrentFile::tokens($context->file->contents);
        foreach ($this->changes($tokens, $context) as [$index, $edits]) {
            $token = $tokens->all[$index];
            $replaced = [];
            foreach ($edits as [$first, $last, $text]) {
                $replaced[] = [$tokens->all[$first]->pos, $tokens->all[$last]->pos + strlen($tokens->all[$last]->text), $text];
            }

            yield [new Span($token->pos, $token->pos + strlen($token->text)), $replaced];
        }
    }

    /** @return iterable<array{Span, list<array{int, int, string}>}> the same for what {@see apply()} changes */
    private function rewritten(string $source): iterable
    {
        // As PHP-CS-Fixer, leave a file that does not parse alone: the ports
        // expect whole statements, and could loop on half of one.
        if (!CurrentFile::tokens($source)->parses) {
            return;
        }

        try {
            $code = CurrentFile::code($source);
            $this->apply($code);
        } catch (Unfixable) {
            return;
        }

        foreach (self::parsing($source, $code->groups()) as $group) {
            yield [new Span($group['offset'], $group['offset']), $group['edits']];
        }
    }

    /**
     * A last line of defence: no fix may turn a file that parses into one that
     * does not.
     *
     * @param list<array{offset: int, edits: list<array{int, int, string}>}> $groups
     *
     * @return list<array{offset: int, edits: list<array{int, int, string}>}>
     */
    private static function parsing(string $source, array $groups): array
    {
        $kept = [];
        $untried = [] === $groups ? [] : [$groups];
        $attempts = max(self::MIN_ATTEMPTS, intdiv(self::PARSED_BYTES, max(1, strlen($source))));
        for ($attempt = 0; $attempt < $attempts && [] !== $untried; ++$attempt) {
            $batch = array_shift($untried);
            if (Code::parses(self::patched($source, [...$kept, ...$batch]))) {
                array_push($kept, ...$batch);
            } elseif (count($batch) > 1) {
                array_unshift($untried, ...array_chunk($batch, max(1, (int) ceil(count($batch) / 2))));
            }
        }

        return $kept;
    }

    /** @param list<array{offset: int, edits: list<array{int, int, string}>}> $groups */
    private static function patched(string $source, array $groups): string
    {
        $edits = array_merge(...array_column($groups, 'edits'));
        rsort($edits);
        foreach ($edits as [$start, $end, $text]) {
            $source = substr_replace($source, $text, $start, $end - $start);
        }

        return $source;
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
    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        throw new \LogicException(static::class.' implements neither changes() nor apply().');
    }

    /** Changes the tokens as the fixer would, starting each change with {@see Code::change()}. */
    protected function apply(Code $code): void
    {
    }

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
