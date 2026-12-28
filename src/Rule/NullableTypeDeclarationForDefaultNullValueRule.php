<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `nullable_type_declaration_for_default_null_value`:
 * `string $a = null` becomes `?string $a = null`, and `A|B $a = null` becomes
 * `A|B|null $a = null`.
 *
 * Ported from `NullableTypeDeclarationForDefaultNullValueFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NullableTypeDeclarationForDefaultNullValueRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'nullable_type_declaration_for_default_null_value';
    }

    protected function name(): string
    {
        return 'Nullable type declaration for default null value';
    }

    protected function message(): string
    {
        return 'A parameter that defaults to `null` must say that its type accepts it.';
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = CurrentFile::nodes($tokens, $file);
        foreach ($nodes->of(NodeKind::FunctionLikeParameter) as $parameter) {
            $hint = $nodes->child($parameter, NodeKind::Hint);
            $default = $nodes->child($parameter, NodeKind::FunctionLikeParameterDefaultValue);
            $equals = null === $default ? null : $nodes->first($default);
            $value = null === $equals ? null : $tokens->next($equals);
            if (null === $hint || null === $value || 'null' !== strtolower($tokens->all[$value]->text) || $value !== $nodes->last($default)) {
                continue;
            }

            $first = $nodes->first($hint);
            $last = $nodes->last($hint);
            if (null === $first || null === $last || in_array(strtolower($tokens->all[$first]->text), ['?', 'mixed', 'null'], true)) {
                continue;
            }

            $union = false;
            $intersection = false;
            for ($i = $first; $i <= $last; ++$i) {
                if ('null' === strtolower($tokens->all[$i]->text)) {
                    continue 2;
                }

                $union = $union || '|' === $tokens->all[$i]->text;
                $intersection = $intersection || '&' === $tokens->all[$i]->text;
            }

            $rewrite = new Rewrite($tokens);
            if ($union) {
                $rewrite->append($last, '|null');
            } elseif ($intersection) {
                $rewrite->prepend($first, '(');
                $rewrite->append($last, ')|null');
            } else {
                $rewrite->prepend($first, '?');
            }

            yield $first => $rewrite;
        }
    }
}
