<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Message\AbstractMessageRule;
use Sanis\MagoSymfony\Message\Message;

/**
 * A value goes into a message through `sprintf()`, not by concatenation or
 * interpolation. Strings concatenated to split a long line are not reported.
 */
final class ExceptionMessageSprintfRule extends AbstractMessageRule
{
    protected function code(): string
    {
        return 'exception_message_sprintf';
    }

    protected function name(): string
    {
        return 'Exception messages built with sprintf';
    }

    protected function description(): string
    {
        return 'Build the message of an exception with `sprintf()`.';
    }

    protected function message(Message $message): iterable
    {
        if ($message->built) {
            yield [$message->node->span, 'Build the message with `sprintf()`, not by concatenation or interpolation.'];
        }
    }
}
