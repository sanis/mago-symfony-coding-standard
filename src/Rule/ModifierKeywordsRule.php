<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Linter\LintContext;
use Sanis\MagoSymfony\Syntax\AbstractCodeRule;
use Sanis\MagoSymfony\Syntax\ClassElements;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `modifier_keywords`: declares the visibility of constants,
 * properties and methods, and orders their modifiers: `final` or `abstract`,
 * visibility, set visibility, `static` or `readonly`, type.
 *
 * Ported from `ModifierKeywordsFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class ModifierKeywordsRule extends AbstractCodeRule
{
    protected function fixerName(): string
    {
        return 'modifier_keywords';
    }

    protected function name(): string
    {
        return 'Modifier keywords';
    }

    protected function message(): string
    {
        return 'Declare the visibility, and order the modifiers.';
    }

    private const KINDS = [ClassMember::METHOD, ClassMember::PROPERTY, ClassMember::PROMOTED_PROPERTY, ClassMember::CONSTANT];

    protected function changes(Tokens $tokens, LintContext $context): iterable
    {
        foreach ((new ClassElements($tokens))->all as $class) {
            foreach ($class->members as $member) {
                if (!in_array($member->kind, self::KINDS, true)) {
                    continue;
                }

                $anchor = $this->anchor($tokens, $member);
                $first = [] === $member->modifiers ? $anchor : $member->modifiers[0]->first;
                $ordered = $this->ordered($tokens, $member, $first, $anchor);
                if ($ordered !== $this->text($tokens, $first, $anchor)) {
                    yield [$member->keyword, [[$first, $anchor, $ordered]]];
                }
            }
        }
    }

    /** What the modifiers have to stand in front of. */
    private function anchor(Tokens $tokens, ClassMember $member): int
    {
        if (null !== $member->type) {
            return $member->type;
        }

        // Unlike upstream, a reference keeps the modifiers in front of its `&`.
        $previous = $tokens->previous($member->keyword);
        if (ClassMember::PROMOTED_PROPERTY === $member->kind && null !== $previous && '&' === $tokens->all[$previous]->text) {
            return $previous;
        }

        return $member->keyword;
    }

    /**
     * The tokens `$first` to `$anchor` with the modifiers moved in front of the
     * anchor one by one, as upstream moves them.
     */
    private function ordered(Tokens $tokens, ClassMember $member, int $first, int $anchor): string
    {
        $items = [];
        /** @var array<string, int> $found by group, the position in `$items` */
        $found = [];
        for ($i = $first; $i <= $anchor; ++$i) {
            $text = $tokens->all[$i]->text;
            foreach ($member->modifiers as $modifier) {
                if ($modifier->first === $i) {
                    $text = $this->text($tokens, $i, $modifier->last);
                    $group = match ($modifier->name) {
                        'abstract', 'final' => 'inheritance',
                        'public', 'protected', 'private', 'var' => 'visibility',
                        'public(set)', 'protected(set)', 'private(set)' => 'set',
                        default => $modifier->name,
                    };
                    $found[$group] = count($items);
                    $i = $modifier->last;
                }
            }

            $items[] = $text;
        }

        $target = count($items) - 1;

        // `static` and `readonly` never stand together.
        foreach ([$found['static'] ?? $found['readonly'] ?? null, $found['set'] ?? null] as $keyword) {
            if (null !== $keyword) {
                $target = $this->place($items, $keyword, $target);
            }
        }

        $visibility = $found['visibility'] ?? null;
        if (null === $visibility) {
            array_splice($items, $target, 0, ['public', ' ']);
        } else {
            if ('var' === strtolower($items[$visibility])) {
                $items[$visibility] = 'public';
            }

            $target = $this->place($items, $visibility, $target);
        }

        if (isset($found['inheritance'])) {
            $this->place($items, $found['inheritance'], $target);
        }

        return implode('', $items);
    }

    /**
     * Puts the keyword at `$from` in front of `$target`, a space apart.
     *
     * @param array<int, string> $items
     *
     * @return int where the keyword to put the next one in front of now stands
     */
    private function place(array &$items, int $from, int $target): int
    {
        if (' ' === ($items[$from + 1] ?? null) && (($from + 2) === $target || ($from + 3) === $target && '&' === $items[$from + 2])) {
            return $from;
        }

        array_splice($items, $target, 0, [$items[$from], ' ']);
        $items[$from] = '';
        if (isset($items[$from + 1]) && '' !== $items[$from + 1] && '' === trim($items[$from + 1])) {
            $items[$from + 1] = '';
        }

        return $target;
    }
}
