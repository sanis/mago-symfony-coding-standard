<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Imports;

/** One token of a {@see Buffer}. */
final class Token
{
    /** The `namespace` of a relative name such as `namespace\Foo`. */
    public const NAMESPACE_OPERATOR = -1;

    /** The name of a named argument, which names no class, function or constant. */
    public const ARGUMENT_NAME = -2;

    /** What the token stands for, where its kind alone does not say. */
    public ?string $role = null;

    /** The text as it was read, and its offset; `null` for a token added later. */
    public readonly ?string $original;

    public function __construct(
        public int $id,
        public string $text,
        public readonly ?int $pos = null,
    ) {
        $this->original = null === $pos ? null : $text;
    }

    public function isUnchanged(): bool
    {
        return $this->text === $this->original;
    }
}
