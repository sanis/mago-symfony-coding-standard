<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Imports;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\OptInRuleInterface;

/**
 * A rule about imports and class names.
 *
 * The rule changes a {@see Buffer} the way PHP-CS-Fixer changes its tokens, and
 * what differs afterwards is reported. Mago applies the edits of one issue all
 * or not at all, so edits that only make sense together share an issue.
 */
abstract class AbstractImportRule implements Rule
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
        foreach ($this->issues(CurrentFile::buffer($context->file->contents)) as $edits) {
            $context->cancellation->throwIfCancelled();

            $issue = Issue::new($this->message(), new Span($edits[0][0], max($edits[0][1], $edits[0][0])));
            foreach ($edits as [$start, $end, $replacement]) {
                $issue = $issue->withEdit(TextEdit::replace(new Span($start, $end), $replacement));
            }

            $context->report($issue);
        }
    }

    /** The PHP-CS-Fixer rule this one ports; the issue code is `symfony/` plus this. */
    abstract protected function fixerName(): string;

    abstract protected function name(): string;

    abstract protected function message(): string;

    /** Whether a fix has to import what the code imported before. */
    protected function keepsImports(): bool
    {
        return false;
    }

    /** @return list<Import> */
    protected function keptImports(Buffer $tokens): array
    {
        return [];
    }

    /** Changes the tokens the way the fixer does. */
    protected function apply(Buffer $tokens): void
    {
    }

    /**
     * The edits of each issue. By default there is one issue for each block of
     * import statements that changes, with one edit over the whole block: of
     * two rules that change a block, Mago then applies the one registered
     * first, and the other one on what that left, as PHP-CS-Fixer runs its
     * fixers one after another.
     *
     * @return iterable<list<array{int, int, string}>> start and end offset, and the new text
     */
    protected function issues(Buffer $tokens): iterable
    {
        $this->apply($tokens);
        $edits = $tokens->edits();
        // Most files need no change, and what follows reads the whole file.
        if ([] === $edits) {
            return;
        }

        $before = CurrentFile::buffer($tokens->original);
        $blocks = self::blocks($before);
        $imported = $this->keepsImports() ? self::imported($before) : null;
        $kept = self::signatures($this->keptImports($before));
        $otherCode = self::otherCode($before);

        $changed = [];
        foreach ($edits as $edit) {
            $block = 0;
            foreach ($blocks as $number => [$start]) {
                if ($start <= $edit[1]) {
                    $block = $number;
                }
            }

            $changed[$block][] = $edit;
        }

        foreach ($changed as $block => $edits) {
            [$start, $end] = $blocks[$block] ?? [$edits[0][0], $edits[0][1]];
            $start = min($start, $edits[0][0]);
            $end = max($end, $edits[count($edits) - 1][1]);

            $text = '';
            $from = $start;
            foreach ($edits as [$editStart, $editEnd, $replacement]) {
                $text .= substr($tokens->original, $from, $editStart - $from).$replacement;
                $from = $editEnd;
            }

            $text .= substr($tokens->original, $from, $end - $from);

            // Some comments leave PHP-CS-Fixer's way of rewriting nothing that parses.
            // A file this PHP cannot parse to begin with says nothing about the fix.
            $fixed = substr_replace($tokens->original, $text, $start, $end - $start);
            if (!Buffer::parses($fixed) && Buffer::parses($tokens->original)) {
                continue;
            }

            $result = new Buffer($fixed);
            if (self::otherCode($result) !== $otherCode || [] !== array_diff($kept, self::imported($result)) || null !== $imported && self::imported($result) !== $imported) {
                continue;
            }

            yield [[$start, $end, $text]];
        }
    }

    /** @return list<string> the kind, name and alias of every import, in an order of their own */
    private static function imported(Buffer $tokens): array
    {
        $imported = self::signatures(Imports::declarations($tokens));
        sort($imported);

        return $imported;
    }

    /**
     * @param list<Import> $imports
     *
     * @return list<string> the kind, name and alias of each
     */
    private static function signatures(array $imports): array
    {
        return array_map(
            static fn (Import $import): string => $import->type.' '.ltrim($import->fullName, '\\').' '.$import->shortName,
            $imports,
        );
    }

    /** @return list<string> */
    private static function otherCode(Buffer $tokens): array
    {
        $code = [];
        for ($index = 0; $index < $tokens->count(); ++$index) {
            if ($tokens->is($index, T_USE) && $tokens->hasRole($index, 'import')) {
                $index = $tokens->nextOf($index, ';', T_CLOSE_TAG) ?? $index;
            } elseif (!$tokens->is($index, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_CLOSE_TAG)) {
                $code[] = $tokens->text($index);
            }
        }

        return $code;
    }

    /** @return list<array{int, int}> where each run of adjacent import statements starts and ends */
    private static function blocks(Buffer $tokens): array
    {
        $blocks = [];
        $last = null;
        $start = 0;
        $number = -1;
        foreach (Imports::indexes($tokens) as $index) {
            $end = $tokens->nextOf($index, ';', T_CLOSE_TAG) ?? $index;
            $token = $tokens->token($end);
            if (null === $last || $tokens->next($last) !== $index) {
                $start = (int) $tokens->token($index)->offset;
                ++$number;
            }

            $blocks[$number] = [$start, (int) $token->offset + (';' === $token->text ? 1 : 0)];
            $last = $tokens->is($end, T_CLOSE_TAG) ? $tokens->nextOf($end, T_OPEN_TAG) : $end;
        }

        return array_values($blocks);
    }
}
