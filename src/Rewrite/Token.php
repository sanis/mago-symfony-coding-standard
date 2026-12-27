<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rewrite;

/** One token of {@see Code}, as it is now and as it was in the file. */
final class Token
{
    /** The text in the file; null for a token a rule has inserted. */
    public readonly ?string $original;

    /** The change of {@see Code::change()} that last touched the token. */
    public int $change = 0;

    public function __construct(
        public int $id,
        public string $text,
        public readonly ?int $offset = null,
        /** What the token is part of, where its kind or character alone does not say. */
        public ?string $role = null,
    ) {
        $this->original = null === $offset ? null : $text;
    }

    public static function of(string $text, int $id = 0): self
    {
        return new self(0 === $id && 1 === strlen($text) ? ord($text) : $id, $text);
    }
}
