<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\PHPVersion;
use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\OptInRuleInterface;
use Sanis\MagoSymfony\PhpDoc\Declarations;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/** Ported from PhpdocReadonlyClassCommentToKeywordFixer (MIT, see THIRD_PARTY_NOTICES.md). */
final class PhpdocReadonlyClassCommentToKeywordRule extends AbstractTokenRule implements OptInRuleInterface
{
    protected function fixerName(): string
    {
        return 'phpdoc_readonly_class_comment_to_keyword';
    }

    protected function name(): string
    {
        return 'Readonly classes';
    }

    protected function message(): string
    {
        return 'Replace the readonly annotation with the class modifier.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        if (!$file->phpVersion->isAtLeast(PHPVersion::fromParts(8, 2))) {
            return;
        }

        foreach ($tokens->all as $index => $token) {
            if (!$token->is(T_DOC_COMMENT) || !str_contains($token->text, '@readonly')) {
                continue;
            }

            $class = Declarations::after($tokens, $index);
            if (null === $class || !$tokens->is($class, T_CLASS)) {
                continue;
            }

            $readonly = false;
            for ($i = $index + 1; $i < $class; ++$i) {
                if ($tokens->is($i, T_ATTRIBUTE)) {
                    continue 2;
                }

                $readonly = $readonly || $tokens->is($i, T_READONLY);
            }

            $doc = new DocBlock($token->text);
            $tags = $doc->getAnnotationsOfType(['readonly']);
            if ([] === $tags || !$readonly && !$this->allowsReadonly($tokens, $class)) {
                continue;
            }

            foreach ($tags as $tag) {
                $tag->remove();
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, $doc->getContent());
            if (!$readonly) {
                $rewrite->prepend($class, 'readonly ');
            }

            yield $index => $rewrite;
        }
    }

    /** PHP rejects untyped or static properties and property defaults in readonly classes. */
    private function allowsReadonly(Tokens $tokens, int $class): bool
    {
        $open = $tokens->nextOf($class, '{');
        if (null === $open || null === ($end = $tokens->blockEnd($open))) {
            return false;
        }

        $static = false;
        $parametersEnd = $open;
        for ($i = $open + 1; $i < $end; ++$i) {
            if ($tokens->is($i, T_PUBLIC, T_PRIVATE, T_PROTECTED)) {
                // An untyped promoted property is invalid in a readonly class too.
                $next = $tokens->next($i);
                if (null !== $next && $tokens->is($next, '&')) {
                    $next = $tokens->next($next);
                }

                if ($tokens->is($next, T_VARIABLE)) {
                    return false;
                }
            }

            if ($tokens->is($i, '(') && $i > $parametersEnd) {
                // Defaults on parameters (including promoted ones) are allowed.
                $parametersEnd = $tokens->blockEnd($i) ?? $i;
            } elseif ($tokens->is($i, '[', T_ATTRIBUTE, '{')) {
                $static = $static && !$tokens->is($i, '{');
                $i = $tokens->blockEnd($i) ?? $end;
            } elseif ($tokens->is($i, T_STATIC)) {
                $static = true;
            } elseif ($tokens->is($i, ';')) {
                $static = false;
            } elseif (
                $i > $parametersEnd
                && $tokens->is($i, T_VARIABLE)
                && (
                    $static
                    || $tokens->is($tokens->previous($i), T_VAR, T_READONLY, T_FINAL)
                    || $tokens->is($tokens->next($i), '=')
                )
            ) {
                return false;
            }
        }

        return true;
    }
}
