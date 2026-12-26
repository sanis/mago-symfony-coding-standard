<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Imports;

/** One namespace of a file, or the global one of a file without any. */
final class NamespaceScope
{
    public function __construct(
        public readonly string $name,
        public readonly int $start,
        public readonly int $declarationEnd,
        public readonly int $end,
    ) {
    }
}
