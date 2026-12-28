<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\FunctionBodies;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Nodes;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `lambda_not_used_import`: a closure imports only what it uses.
 *
 * Ported from `LambdaNotUsedImportFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class LambdaNotUsedImportRule extends AbstractTokenRule
{
    private const SUPERGLOBALS = ['$_COOKIE', '$_ENV', '$_FILES', '$_GET', '$_POST', '$_REQUEST', '$_SERVER', '$_SESSION', '$GLOBALS'];

    protected function fixerName(): string
    {
        return 'lambda_not_used_import';
    }

    protected function name(): string
    {
        return 'Lambda not used import';
    }

    protected function message(): string
    {
        return 'The closure does not use what it imports.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = CurrentFile::nodes($tokens, $file);
        $reading = null;
        $scopes = null;
        foreach ($nodes->of(NodeKind::Closure) as $closure) {
            $use = $nodes->child($closure, NodeKind::ClosureUseClause);
            $body = $nodes->child($closure, NodeKind::Block);
            if (null === $use || null === $body) {
                continue;
            }

            $keyword = $nodes->first($use);
            $close = $nodes->last($use);
            $open = null === $keyword ? null : $tokens->next($keyword);
            $first = $nodes->first($body);
            $last = $nodes->last($body);
            if (null === $keyword || null === $close || null === $open || null === $first || null === $last) {
                continue;
            }

            // The names to check, by the variable, and how many are imported.
            $imports = [];
            $count = 0;
            foreach ($nodes->children($use) as $import) {
                if (NodeKind::ClosureUseClauseVariable !== $import->kind) {
                    continue;
                }

                ++$count;
                $name = $nodes->last($import);
                if (null === $name || $tokens->is($tokens->previous($name), '&')) {
                    continue;
                }

                $variable = $tokens->all[$name]->text;
                if ('$this' !== $variable && !in_array($variable, self::SUPERGLOBALS, true)) {
                    $imports[$variable] = $name;
                }
            }

            if ([] === $imports) {
                continue;
            }

            // `get_defined_vars()` reads them all, which PHP-CS-Fixer overlooks.
            $reading ??= array_flip(array_map(
                static fn ($call): int => $call->name,
                GlobalFunctionCalls::of($file->contents)->named('compact', 'get_defined_vars'),
            ));
            $scopes ??= $this->scopes($tokens, $nodes);
            $unused = $this->unused($tokens, $imports, $first, $last, $reading, $scopes);
            if ([] === $unused) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            if (count($unused) === $count) {
                $this->removeClause($tokens, $rewrite, $keyword, $close);
            } else {
                foreach (array_reverse($unused) as $name) {
                    $this->removeImport($tokens, $rewrite, $name);
                }
            }

            yield $keyword => $rewrite;
        }
    }

    /** @return array<int, int> the `}` of each body with variables of its own, by its `{` */
    private function scopes(Tokens $tokens, Nodes $nodes): array
    {
        $scopes = FunctionBodies::classBodies($tokens, $nodes);
        foreach ($nodes->of(NodeKind::Closure, NodeKind::Function) as $function) {
            $block = $nodes->child($function, NodeKind::Block);
            $open = null === $block ? null : $nodes->first($block);
            $close = $nodes->last($function);
            if (null !== $open && null !== $close) {
                $scopes[$open] = $close;
            }
        }

        return $scopes;
    }

    /**
     * @param non-empty-array<string, int> $imports
     * @param array<int, int>              $reading the calls that read variables by their names, as keys
     * @param array<int, int>              $scopes
     *
     * @return list<int> the tokens of the imports the body does not use
     */
    private function unused(Tokens $tokens, array $imports, int $first, int $last, array $reading, array $scopes): array
    {
        // The bodies of functions and classes inside have variables of their own.
        for ($i = $first + 1; $i <= $last; ++$i) {
            if (isset($scopes[$i])) {
                $i = $scopes[$i];

                continue;
            }

            if (isset($reading[$i]) || FunctionBodies::isIndirect($tokens, $i)) {
                return [];
            }

            $token = $tokens->all[$i];
            if ($token->is(T_VARIABLE)) {
                unset($imports[$token->text]);
            } elseif ($token->is(T_STRING_VARNAME)) {
                unset($imports['$'.$token->text]);
            }
        }

        return array_values($imports);
    }

    /**
     * `use` and everything up to its `)`, but for the comments. PHP-CS-Fixer
     * takes the whitespace after the `)` along when the clause has some itself.
     */
    private function removeClause(Tokens $tokens, Rewrite $rewrite, int $keyword, int $close): void
    {
        $spaced = false;
        for ($i = $close; $i >= $keyword; --$i) {
            if ($tokens->is($i, T_COMMENT, T_DOC_COMMENT)) {
                continue;
            }

            if ($tokens->is($i, T_WHITESPACE) && $tokens->is($i - 1, T_COMMENT, T_DOC_COMMENT)) {
                continue;
            }

            $spaced = $spaced || $tokens->is($i, T_WHITESPACE);
            $rewrite->delete($i);
        }

        // A comment before the `)` keeps it where it is.
        $comment = $tokens->is($close - 1, T_WHITESPACE) ? $close - 2 : $close - 1;
        if ($spaced && !$tokens->is($comment, T_COMMENT, T_DOC_COMMENT) && $tokens->is($close + 1, T_WHITESPACE)) {
            $rewrite->delete($close + 1);
        }
    }

    private function removeImport(Tokens $tokens, Rewrite $rewrite, int $name): void
    {
        $rewrite->delete($name);

        $previous = $this->standing($tokens, $rewrite, $name, -1);
        if (null === $previous) {
            return;
        }

        if (',' === $tokens->all[$previous]->text) {
            $rewrite->delete($previous);
        } elseif ('(' === $tokens->all[$previous]->text) {
            $next = $this->standing($tokens, $rewrite, $name, 1);
            if (null !== $next && ',' === $tokens->all[$next]->text) {
                $rewrite->delete($next);
            }
        }
    }

    /** The nearest token in a direction that is still there and is not a comment. */
    private function standing(Tokens $tokens, Rewrite $rewrite, int $from, int $direction): ?int
    {
        for ($i = $from + $direction; isset($tokens->all[$i]); $i += $direction) {
            if (!$tokens->all[$i]->isIgnorable() && '' !== $rewrite->text($i)) {
                return $i;
            }
        }

        return null;
    }
}
