<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Span;
use Sanis\MagoSymfony\Syntax\Declarations;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * Finds docblock annotations of certain classes.
 *
 * A tag counts when the file's imports resolve it to one of those classes, so a
 * PHPDoc tag or another library's annotation of the same name never does.
 */
abstract class AbstractAnnotationRule extends AbstractApplicationRule
{
    final public function lint(LintContext $context): void
    {
        $tokens = new Tokens($context->file->contents);
        $imports = (new Declarations($tokens))->imports();

        foreach ($tokens->all as $token) {
            if (!$token->is(T_DOC_COMMENT)) {
                continue;
            }

            // A tag stands first on its line, after the `/**` or the `*`.
            preg_match_all('~^[ \t]*(?:/\*\*|\*)?[ \t]*(@\\\\?[A-Za-z_][\w\\\\]*)~m', $token->text, $matches, PREG_OFFSET_CAPTURE);
            foreach ($matches[1] as [$tag, $offset]) {
                if ($this->isAnnotation($this->resolve(substr($tag, 1), $imports))) {
                    $start = $token->pos + $offset;
                    $this->report($context, new Span($start, $start + strlen($tag)));
                }
            }
        }
    }

    /** @param string $class a lower-cased fully qualified name */
    abstract protected function isAnnotation(string $class): bool;

    /** @param array<string, string> $imports */
    private function resolve(string $name, array $imports): string
    {
        $name = strtolower($name);
        if (str_starts_with($name, '\\')) {
            return substr($name, 1);
        }

        [$first, $rest] = [...explode('\\', $name, 2), null];

        return isset($imports[$first]) ? $imports[$first].(null === $rest ? '' : '\\'.$rest) : '';
    }
}
