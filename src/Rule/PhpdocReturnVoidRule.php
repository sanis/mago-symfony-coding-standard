<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\PhpDoc\Declarations;
use Sanis\MagoSymfony\PhpDoc\Tags;
use Sanis\MagoSymfony\Syntax\AbstractReportRule;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * No `@return void`: a function that returns nothing needs no `@return`.
 *
 * Where the function returns a value or yields, the docblock is wrong in another
 * way and nothing is said.
 */
final class PhpdocReturnVoidRule extends AbstractReportRule
{
    protected function code(): string
    {
        return 'phpdoc_return_void';
    }

    protected function name(): string
    {
        return 'No @return void';
    }

    protected function description(): string
    {
        return 'Omit `@return` where a function returns nothing.';
    }

    protected function reports(SourceFile $file): iterable
    {
        $tokens = CurrentFile::tokens($file->contents);
        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_DOC_COMMENT)) {
                continue;
            }

            $returns = [];
            foreach (Tags::in($token) as [$name, $span, $annotation]) {
                if ('return' === $name) {
                    $returns[] = [$span, $annotation];
                }
            }

            if (1 !== count($returns) || 'void' !== strtolower(trim((string) $returns[0][1]->getTypesContent()))) {
                continue;
            }

            $keyword = Declarations::after($tokens, $index);
            if (!$tokens->is($keyword, T_FUNCTION) || $this->returnsSomething($tokens, (int) $keyword)) {
                continue;
            }

            yield [$returns[0][0], 'Omit `@return` where a function returns nothing.'];
        }
    }

    private function returnsSomething(Tokens $tokens, int $function): bool
    {
        $open = $tokens->nextOf($function, '(');
        $body = null === $open ? null : $tokens->blockEnd($open);
        while (null !== $body && !in_array($tokens->all[$body]->text, ['{', ';'], true)) {
            $body = $tokens->next($body);
        }

        $end = null === $body || ';' === $tokens->all[$body]->text ? null : $tokens->blockEnd($body);
        for ($i = (int) $body + 1; null !== $end && $i < $end; ++$i) {
            if ($tokens->is($i, T_FUNCTION)) {
                // Its returns are its own.
                $brace = $tokens->nextOf($i, '{');
                $i = null === $brace ? $end : $tokens->blockEnd($brace) ?? $end;
            } elseif ($tokens->is($i, T_YIELD, T_YIELD_FROM) || $tokens->is($i, T_RETURN) && ';' !== $tokens->all[$tokens->next($i) ?? $i]->text) {
                return true;
            }
        }

        return false;
    }
}
