<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Message;

use Mago\Sdk\Syntax\Node;

/** What one file shows of the message of an exception. */
final class Message
{
    /**
     * @param Node              $node       the argument that is the message
     * @param list<string|null> $parts      its text in order, null where a value goes in that the file does not show
     * @param bool              $built      whether values are concatenated or interpolated into it
     * @param list<Node>        $classNames the `::class` of objects that go into it as they are
     */
    public function __construct(
        public readonly Node $node,
        public readonly array $parts,
        public readonly bool $built,
        public readonly array $classNames,
    ) {
    }
}
