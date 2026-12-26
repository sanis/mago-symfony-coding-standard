<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/**
 * One call of a global function, as token positions.
 */
final class FunctionCall
{
    /**
     * @param int                   $name          the name token, which includes a leading `\`
     * @param string                $function      the lowercased name, without `\`
     * @param bool                  $qualified     whether it is written with a leading `\`
     * @param list<array{int, int}> $arguments     first and last token of each argument,
     *                                             with the whitespace and comments around it
     * @param int|null              $trailingComma the `,` after the last argument
     * @param bool                  $plain         whether no argument is named or unpacked
     */
    public function __construct(
        public readonly int $name,
        public readonly string $function,
        public readonly bool $qualified,
        public readonly int $open,
        public readonly int $close,
        public readonly array $arguments,
        public readonly ?int $trailingComma,
        private readonly bool $plain,
    ) {
    }

    /**
     * Whether every argument is positional, so it can leave the argument list
     * without breaking the code, as `name: $a` or `...$a` could not.
     */
    public function hasOnlyPlainArguments(): bool
    {
        return $this->plain;
    }

    public function contains(self $other): bool
    {
        return $other->name > $this->open && $other->name < $this->close;
    }
}
