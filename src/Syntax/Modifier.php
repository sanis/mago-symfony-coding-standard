<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Syntax;

/** A modifier keyword of a class member, such as `final` or `private(set)`. */
final class Modifier
{
    /**
     * @param string $name  lowercased, without whitespace
     * @param int    $first token index
     * @param int    $last  token index, above `$first` only for `(set)` read by PHP older than 8.4
     */
    public function __construct(
        public readonly string $name,
        public readonly int $first,
        public readonly int $last,
    ) {
    }
}
