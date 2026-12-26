<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Imports;

/** One imported name. */
final class Import
{
    public const CLASSLIKE = 'class';
    public const FUNCTION = 'function';
    public const CONSTANT = 'const';

    /**
     * @param int      $start      the `use` of the statement
     * @param int      $end        its `;` or `?>`
     * @param int|null $chunkStart the first token of this name, in a list or group
     */
    public function __construct(
        public readonly string $type,
        public readonly string $fullName,
        public readonly string $shortName,
        public readonly bool $aliased,
        public readonly bool $multi,
        public readonly int $start,
        public readonly int $end,
        public readonly ?int $chunkStart,
        public readonly ?int $chunkEnd,
    ) {
    }
}
