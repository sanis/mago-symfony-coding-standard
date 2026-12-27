<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\ClassElements;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `single_class_element_per_statement`: declares one constant or
 * property per statement. A statement with attributes is left alone.
 *
 * Ported from `SingleClassElementPerStatementFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class SingleClassElementPerStatementRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'single_class_element_per_statement';
    }

    protected function name(): string
    {
        return 'Single class element per statement';
    }

    protected function message(): string
    {
        return 'Declare one constant or property per statement.';
    }

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        foreach ((new ClassElements($tokens))->all as $class) {
            foreach ($class->members as $member) {
                if (ClassMember::PROPERTY !== $member->kind && ClassMember::CONSTANT !== $member->kind) {
                    continue;
                }

                // Attributes would have to be repeated with their arguments.
                if ('#[' === $tokens->all[$member->first]->text) {
                    continue;
                }

                $commas = $this->commas($tokens, $member);
                if ([] === $commas) {
                    continue;
                }

                $separator = ';'.$this->lineBreak($tokens, $member->first).$this->prefix($tokens, $member);
                $edits = [];
                foreach ($commas as $comma) {
                    $edits[] = [$comma, $tokens->is($comma + 1, T_WHITESPACE) ? $comma + 1 : $comma, $separator];
                }

                yield [$commas[0], $edits];
            }
        }
    }

    /** @return list<int> the commas between the elements */
    private function commas(Tokens $tokens, ClassMember $member): array
    {
        $commas = [];
        for ($i = $member->keyword; $i < $member->end; ++$i) {
            $text = $tokens->all[$i]->text;
            if (in_array($text, ['(', '[', '#[', '{', '${'], true)) {
                $i = $tokens->blockEnd($i) ?? $member->end;
            } elseif (',' === $text) {
                $commas[] = $i;
            }
        }

        return $commas;
    }

    /** The modifiers, `const` and type that every element needs. */
    private function prefix(Tokens $tokens, ClassMember $member): string
    {
        $name = $member->keyword;
        // Unlike upstream, the type of a typed constant is repeated too.
        if (ClassMember::CONSTANT === $member->kind) {
            $equals = $tokens->nextOf($member->keyword, '=');
            $name = null === $equals ? $name : (int) $tokens->previous($equals);
        }

        $prefix = '';
        $dropped = false;
        for ($i = $member->first; $i < $name; ++$i) {
            if ($tokens->all[$i]->is([T_COMMENT, T_DOC_COMMENT])) {
                $dropped = true;

                continue;
            }

            $prefix .= $this->apart($prefix, $tokens->all[$i]->text, $dropped).$tokens->all[$i]->text;
            $dropped = false;
        }

        // Unlike upstream, words that only a comment separated stay apart.
        $prefix .= $this->apart($prefix, $tokens->all[$name]->text, $dropped);

        return $prefix;
    }

    /** A space, if a dropped comment was all there was between the two. */
    private function apart(string $before, string $after, bool $dropped): string
    {
        return $dropped && '' === trim(substr($before, -1)) || !$dropped || '' === trim($after[0]) ? '' : ' ';
    }

    /** The whitespace in front of the statement, without blank lines. */
    private function lineBreak(Tokens $tokens, int $first): string
    {
        if (!$tokens->is($first - 1, T_WHITESPACE)) {
            return '';
        }

        $space = $tokens->all[$first - 1]->text;

        return 1 === preg_match('/\r?\n/', $space, $matches) ? $matches[0].trim($space, "\r\n") : $space;
    }
}
