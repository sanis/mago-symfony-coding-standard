<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\ClassElements;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `ordered_traits`: sorts consecutive trait imports, and the
 * traits of one import, by name.
 *
 * Ported from `OrderedTraitsFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class OrderedTraitsRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'ordered_traits';
    }

    protected function name(): string
    {
        return 'Ordered traits';
    }

    protected function message(): string
    {
        return 'Sort the trait imports by name.';
    }

    protected function isRisky(): bool
    {
        return true;
    }

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        foreach ((new ClassElements($tokens))->all as $class) {
            $group = [];
            foreach ([...$class->members, null] as $member) {
                if (null !== $member && ClassMember::TRAIT_USE === $member->kind) {
                    $group[] = $member;

                    continue;
                }

                if ([] !== $group) {
                    yield from $this->sorted($tokens, $class->open, $group);
                    $group = [];
                }
            }
        }
    }

    /**
     * @param int                         $open  the `{` of the class
     * @param non-empty-list<ClassMember> $group
     *
     * @return iterable<array{int, non-empty-list<array{int, int, string}>}>
     */
    private function sorted(Tokens $tokens, int $open, array $group): iterable
    {
        $places = [];
        $statements = [];
        foreach ($group as $position => $member) {
            // A comment above the import moves with it.
            $previous = (int) $tokens->previous($member->keyword);
            $first = (0 === $position && $previous !== $open ? $tokens->lineEnd($previous) : $previous) + 1;
            while ($tokens->is($first, T_WHITESPACE)) {
                ++$first;
            }

            $places[] = [$first, $member->end];
            $statements[] = $this->statement($tokens, $first, $member);
        }

        usort($statements, static fn (array $a, array $b): int => strcasecmp($a[0], $b[0]));

        $edits = [];
        foreach ($places as $i => [$first, $last]) {
            if ($this->text($tokens, $first, $last) !== $statements[$i][1]) {
                $edits[] = [$first, $last, $statements[$i][1]];
            }
        }

        if ([] !== $edits) {
            yield [$group[0]->keyword, $edits];
        }
    }

    /** @return array{string, string} what the statement sorts by, and its code with its own traits sorted */
    private function statement(Tokens $tokens, int $first, ClassMember $member): array
    {
        $names = [];
        for ($i = $member->keyword + 1; $i <= $member->end; ++$i) {
            if ('{' === $tokens->all[$i]->text) {
                break;
            }

            if ($tokens->is($i, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE)) {
                $names[$i] = $tokens->all[$i]->text;
            }
        }

        $spelled = static fn (string $name): string => (string) preg_replace('/^namespace(?=\\\\)/i', '', $name);
        $ordered = array_values($names);
        usort($ordered, static fn (string $a, string $b): int => strcasecmp(ltrim($spelled($a), '\\'), ltrim($spelled($b), '\\')));
        $replacements = array_combine(array_keys($names), $ordered);

        $code = '';
        for ($i = $first; $i <= $member->end; ++$i) {
            $code .= $replacements[$i] ?? $tokens->all[$i]->text;
        }

        return [ltrim(implode('', array_map($spelled, $ordered)), '\\'), $code];
    }
}
