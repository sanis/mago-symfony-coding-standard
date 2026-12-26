<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/** One class, interface, trait or enum, named or anonymous. All positions are token indexes. */
final class ClassLike
{
    /**
     * @param list<string>      $modifiers lowercased, such as `final`
     * @param int|null          $extends   the first name after `extends`
     * @param list<ClassMember> $members
     */
    public function __construct(
        public readonly int $keyword,
        public readonly int $kind,
        public readonly ?string $name,
        public readonly ?int $nameIndex,
        public readonly array $modifiers,
        public readonly ?int $extends,
        public readonly int $open,
        public readonly int $close,
        public readonly array $members,
    ) {
    }

    public function isFinal(): bool
    {
        return in_array('final', $this->modifiers, true);
    }

    /** Whether the body declares a method of this name, in any case. */
    public function method(string $name): ?ClassMember
    {
        foreach ($this->members as $member) {
            if (ClassMember::METHOD === $member->kind && 0 === strcasecmp((string) $member->name, $name)) {
                return $member;
            }
        }

        return null;
    }

    public function has(string $kind): bool
    {
        foreach ($this->members as $member) {
            if ($member->kind === $kind) {
                return true;
            }
        }

        return false;
    }
}
