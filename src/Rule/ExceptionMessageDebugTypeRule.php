<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Message\AbstractMessageRule;
use Sanis\MagoSymfony\Message\Message;

/**
 * `$object::class` names an anonymous class by a path on the machine;
 * `get_debug_type($object)` does not.
 */
final class ExceptionMessageDebugTypeRule extends AbstractMessageRule
{
    protected function code(): string
    {
        return 'exception_message_debug_type';
    }

    protected function name(): string
    {
        return 'get_debug_type() in exception messages';
    }

    protected function description(): string
    {
        return 'Use `get_debug_type()`, not `::class`, for class names in the message of an exception.';
    }

    protected function message(Message $message): iterable
    {
        foreach ($message->classNames as $name) {
            yield [$name->span, 'Use `get_debug_type()` for a class name in a message, not `::class`.'];
        }
    }
}
